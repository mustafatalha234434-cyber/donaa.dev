<?php
// Yönetici girişi. Kullanıcı adını ve şifrenin hash'ini kendin gir.
// Hash'i şöyle üret (PHP kurulu bir bilgisayarda):
//   php -r "echo password_hash('SIFREN', PASSWORD_DEFAULT);"
// Çıkan metni ADMIN_PASSWORD_HASH tırnakları arasına yapıştır.
define('ADMIN_USERNAME', 'spatrules1340');
define('ADMIN_PASSWORD_HASH', '$2y$10$ai1tfWYS7/RlLSfvgk.eF.mXk8jy21HPnS7uhO49h9FqVbE4bBV6i');
