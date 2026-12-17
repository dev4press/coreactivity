export default [
    {
        ignores: [
            'node_modules/**',
            'vendor/**',
            'dist/**',
            'build/**',
            '**/*.min.js',
        ],
    },
    {
        files: [ 'src/**/*.js' ],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'script',
            globals: {
                $: 'readonly',
                jQuery: 'readonly',
                wp: 'readonly',
                ajaxurl: 'readonly',
                ClipboardJS: 'readonly',
                google: 'readonly',
                monthSelectPlugin: 'readonly',
                window: 'readonly',
                document: 'readonly',
                confirm: 'readonly',
            },
        },
        rules: {
            'no-unused-vars': [ 'error', { argsIgnorePattern: '^_' } ],
            'no-undef': 'error',
        },
    },
];
