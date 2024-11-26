let execPhp = require('exec-php');

execPhp('app.php', (err, php, out) => {
    // outprint is now `One'.

    php.my_function(4, 2, (err, result, output, printed) => {
        // result is now `3'
        // output is now `One'.
        // printed is now `Two'.
        console.log(result)
    
    })
})