export default {
  printWidth: 100,
  trailingComma: 'all',
  singleQuote: true,
  semi: true,
  bracketSameLine: false,
  bracketSpacing: true,
  tabWidth: 2,
  vueIndentScriptAndStyle: true,
  overrides: [
    {
      files: '*.yml',
      options: {
        singleQuote: false,
      },
    },
  ],
};
