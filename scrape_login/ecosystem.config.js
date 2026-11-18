module.exports = {
    apps: [
      {
        name: 'login',
        script: 'login.js',
        watch: ['.env_login'],
        ignore_watch: ['assets/*.json'],
      },
      {
        name: 'data',
        script: 'data.js',
        watch: ['.env_data'],
        ignore_watch: ['assets/*.json'],
      },
      {
        name: 'rssb',
        script: 'rssb.js',
        watch: ['.env_rssb'],
        ignore_watch: ['assets/*.json'],
        max_restart: 3,
      },
      {
        name: 'rssb_test',
        script: 'rssb_test.js',
        watch: ['.env_rssb_test'],
        ignore_watch: ['assets/*.json'],
        max_restart: 3,
      },
      {
        name: 'diags',
        script: 'diags.js',
        watch: ['.env_rssb_diags'],
        ignore_watch: ['assets/*.json'],
        max_restart: 3,
      },
      {
        name: 'logout',
        script: 'logout.js',
        ignore_watch: ['assets/*.json'],
      },
    ],
  };
  