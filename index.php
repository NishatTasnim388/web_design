<?php

/*
| XAMPP entry point: lets http://localhost/Nishat/ open the website.
|
| Apache sends every page request here (see .htaccess), and this file simply runs
| Laravel's real entry point, public/index.php. Because this file sits in /Nishat/,
| Laravel knows the website lives at /Nishat/ and builds every link with it,
| for example http://localhost/Nishat/login.
|
| (With "php artisan serve" this file is not used; the server starts from public/.)
*/

require __DIR__.'/public/index.php';
