const { resolve } = require('path');

module.exports = () => {
    return {
        resolve: {
            alias: {
                '@pcp-server-nodejs-sdk': resolve(__dirname, '..', 'node_modules', 'pcp-server-nodejs-sdk')
            }
        }
    };
}