export default {
    extends: [
        'stylelint-config-standard-scss',
        '@wordpress/stylelint-config'
    ],
    ignoreFiles: [
        'build/**',
        '**/vendor/**',
        '**/node_modules/**',
    ],
    rules: {
        'at-rule-no-unknown': null,
        'scss/at-rule-no-unknown': true,

        'selector-class-pattern': null,
        'selector-id-pattern': null,

        'max-nesting-depth': 6,
        'no-descending-specificity': null,

        'rule-empty-line-before': null,
    },
};