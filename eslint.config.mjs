import js from '@eslint/js';
import prettier from 'eslint-plugin-prettier/recommended';
import unusedImports from 'eslint-plugin-unused-imports';
import vue from 'eslint-plugin-vue';
import vuetify from 'eslint-plugin-vuetify';
import globals from 'globals';

export default [
  js.configs.recommended,
  ...vue.configs['flat/essential'],
  ...vuetify.configs['flat/base'],
  prettier,
  {
    plugins: {
      'unused-imports': unusedImports,
    },

    languageOptions: {
      globals: globals.browser,
    },

    rules: {
      'vue/multi-word-component-names': 'off',
      'unused-imports/no-unused-imports': 'error',
      'vue/attributes-order': ['error', { alphabetical: true }],
      'vue/valid-v-slot': ['error', { allowModifiers: true }],
    },
  },
];
