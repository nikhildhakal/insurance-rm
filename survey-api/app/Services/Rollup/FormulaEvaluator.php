<?php

namespace App\Services\Rollup;

/**
 * Arithmetic subset of the class form formulas: numbers, + - * /, postfix %, parentheses,
 * @field references and $row references. Anything else returns null (no eval()).
 */
class FormulaEvaluator
{
    private array $tokens = [];
    private int $position = 0;

    /** @param callable(string):(?float) $resolve receives "@field" or "$3" */
    public static function evaluate(string $expression, callable $resolve): ?float
    {
        $expression = trim($expression);
        $pattern = '/\G\s*(\d+(?:\.\d+)?|@[A-Za-z_][A-Za-z0-9_]*|\$\d+|[-+*\/()%])/';
        $tokens = [];
        $offset = 0;
        while ($offset < strlen($expression)) {
            if (!preg_match($pattern, $expression, $match, 0, $offset)) {
                return null;
            }
            $tokens[] = $match[1];
            $offset += strlen($match[0]);
        }
        if (!$tokens) {
            return null;
        }
        $parser = new self();
        $parser->tokens = $tokens;
        $result = $parser->sum($resolve);

        return $parser->position === count($tokens) ? $result : null;
    }

    private function sum(callable $resolve): ?float
    {
        $value = $this->product($resolve);
        while ($value !== null && in_array($this->tokens[$this->position] ?? null, ['+', '-'], true)) {
            $operator = $this->tokens[$this->position++];
            $next = $this->product($resolve);
            $value = $next === null ? null : ($operator === '+' ? $value + $next : $value - $next);
        }

        return $value;
    }

    private function product(callable $resolve): ?float
    {
        $value = $this->factor($resolve);
        while ($value !== null && in_array($this->tokens[$this->position] ?? null, ['*', '/'], true)) {
            $operator = $this->tokens[$this->position++];
            $next = $this->factor($resolve);
            if ($next === null) {
                return null;
            }
            $value = $operator === '*' ? $value * $next : ($next == 0.0 ? 0.0 : $value / $next);
        }

        return $value;
    }

    private function factor(callable $resolve): ?float
    {
        $value = $this->operand($resolve);
        while ($value !== null && ($this->tokens[$this->position] ?? null) === '%') {
            $this->position++;
            $value /= 100;
        }

        return $value;
    }

    private function operand(callable $resolve): ?float
    {
        $token = $this->tokens[$this->position++] ?? null;
        if ($token === null) {
            return null;
        }
        if ($token === '-') {
            $value = $this->factor($resolve);

            return $value === null ? null : -$value;
        }
        if ($token === '(') {
            $value = $this->sum($resolve);

            return ($this->tokens[$this->position++] ?? null) === ')' ? $value : null;
        }
        if ($token[0] === '@' || $token[0] === '$') {
            return $resolve($token);
        }

        return is_numeric($token) ? (float) $token : null;
    }
}
