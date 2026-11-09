import defaultConfig from '@wordpress/scripts/config/webpack.config.js';

export default {
    ...defaultConfig,
    entry: {
        admin: [ './src/admin.js', './src/admin.scss' ],
        global: './src/global.scss',
    },
    plugins: [
        // WordPress dependencies are declared in the PHP asset registrations.
        ...defaultConfig.plugins.filter( ( plugin ) =>
            ! [ 'DependencyExtractionWebpackPlugin', 'RtlCssPlugin' ].includes( plugin.constructor.name )
        ),
        {
            apply( compiler ) {
                compiler.hooks.thisCompilation.tap( 'RemoveGlobalScript', ( compilation ) => {
                    compilation.hooks.processAssets.tap( {
                        name: 'RemoveGlobalScript',
                        stage: compiler.webpack.Compilation.PROCESS_ASSETS_STAGE_SUMMARIZE,
                    }, () => {
                        compilation.deleteAsset( 'global.js' );
                    } );
                } );
            },
        },
    ],
};