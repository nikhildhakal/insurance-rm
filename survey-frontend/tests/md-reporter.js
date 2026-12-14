import fs from 'fs';

class MarkdownReporter {
  constructor() {
    this.failures = [];
    this.dropdownReports = [];
    this.formulaReports = [];
  }

  onBegin() {
    // Preserve incremental results when new.spec.js is being resumed.
    if (!fs.existsSync('new-test-checkpoint.json')) {
      fs.writeFileSync('test-report.md', '# Test Failure Report\n\n');
    }
  }

  onTestEnd(test, result) {
    const dropdownResults = test.annotations
      .filter(a => a.type === 'dropdown-result')
      .map(a => a.description);

    if (dropdownResults.length > 0) {
      this.dropdownReports.push({ title: test.title, results: dropdownResults });
    }

    const formulaResults = test.annotations
      .filter(a => a.type === 'formula-result')
      .map(a => a.description);
    if (formulaResults.length > 0) this.formulaReports.push({ title: test.title, results: formulaResults });

    if (result.status === 'failed' || result.status === 'timedOut') {
      const projectError = test.annotations.find(a => a.type === 'project-error')?.description;
      const pageUrl = test.annotations.find(a => a.type === 'page-url')?.description;

      this.failures.push({
        title: test.title,
        file: test.location.file,
        line: test.location.line,
        pageUrl: pageUrl || 'Unknown page',
        issue: projectError || 'No project error message captured (likely a selector/timing issue, not a validation error)',
      });
    }
  }

  onEnd() {
    // Preserve runtime diagnostics appended by the test helper.
    const existingReport = fs.existsSync('test-report.md')
      ? fs.readFileSync('test-report.md', 'utf8')
      : '';
    const runtimeDiagnostics = existingReport.match(/\n## (?:Diagnostic|Policy Result) -[\s\S]*$/)?.[0] || '';
    // Keep results written after each completed policy if the process was
    // stopped before Playwright produced its final annotations.
    if (this.dropdownReports.length === 0 && this.formulaReports.length === 0 && fs.existsSync('test-report.md')) {
      fs.appendFileSync('test-report.md', `\n_Run stopped before final report generation: ${new Date().toLocaleString()}_\n`);
      console.log('\nðŸ“„ Preserved incremental results in test-report.md');
      return;
    }

    let content = `# Test Failure Report\n\n`;
    content += `Generated: ${new Date().toLocaleString()}\n\n`;

    if (this.dropdownReports.length > 0) {
      content += `## Dropdown Option Checks\n\n`;
      this.dropdownReports.forEach(d => {
        content += `### ${d.title}\n`;
        d.results.forEach(r => {
          r.split('\n').forEach(line => {
            if (line.trim()) content += `- ${line}\n`;
          });
        });
        content += `\n`;
      });
    }

    if (this.formulaReports.length > 0) {
      content += `## Formula Validation\n\n`;
      this.formulaReports.forEach(d => {
        content += `### ${d.title}\n\n${d.results.join('\n\n')}\n\n`;
      });
    }

    if (this.failures.length === 0) {
      content += `✅ All tests passed. No failures.\n`;
    } else {
      content += `## ${this.failures.length} Failure(s)\n\n`;
      this.failures.forEach((f, i) => {
        content += `### ${i + 1}. ${f.title}\n`;
        content += `- **Page:** ${f.pageUrl}\n`;
        content += `- **Issue:** ${f.issue}\n\n`;
      });
    }

    fs.writeFileSync('test-report.md', content + runtimeDiagnostics);
    console.log('\n📄 Report written to test-report.md');
  }

}

export default MarkdownReporter;
