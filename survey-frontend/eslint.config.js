import { defineConfig, globalIgnores } from 'eslint/config'
import globals from 'globals'
import js from '@eslint/js'
import pluginVue from 'eslint-plugin-vue'
import pluginOxlint from 'eslint-plugin-oxlint'
import skipFormatting from 'eslint-config-prettier/flat'

export default defineConfig([
  {
    name: 'app/files-to-lint',
    files: ['**/*.{vue,js,mjs,jsx}'],
  },

  globalIgnores(['**/dist/**', '**/dist-ssr/**', '**/coverage/**']),

  {
    languageOptions: {
      globals: {
        ...globals.browser,
      },
    },
  },

  {
    // Config files, scripts and Playwright tests run in Node.
    name: 'app/node-files',
    files: ['*.config.js', 'randomize.js', 'tests/**/*.js'],
    languageOptions: {
      globals: {
        ...globals.node,
      },
    },
  },

  js.configs.recommended,
  ...pluginVue.configs['flat/essential'],

  {
    name: 'app/rules',
    rules: {
      // Single-word view names (Dashboard.vue, Login.vue) are used throughout.
      'vue/multi-word-component-names': 'off',
      // The policy wizard shares one reactive form object with its step components,
      // which edit its fields. Still flag reassigning a prop itself.
      'vue/no-mutating-props': ['error', { shallowOnly: true }],
      // Names beside a ...rest are there to leave those keys out of the rest object.
      'no-unused-vars': ['error', { ignoreRestSiblings: true }],
    },
  },

  ...pluginOxlint.buildFromOxlintConfigFile('.oxlintrc.json'),

  skipFormatting,
])
