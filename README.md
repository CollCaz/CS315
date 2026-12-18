# Mini inventory

Use PHP 8 with PDO MySQL, Fileinfo and Mbstring enabled, plus a running local MySQL server. No internet connection is needed.

1. From the project folder, import the schema once into a fresh database with `mysql -u root -p < database.sql`. You can also import the file in phpMyAdmin. It creates the `inventory` database, accounts and categories.
2. In `common.php`, set the PDO username and password to match your local MySQL account. The defaults are `root` and an empty password.
3. Run `php -S 127.0.0.1:8000` and open [the inventory](http://127.0.0.1:8000). If PDO MySQL is installed but disabled, use `php -d extension=pdo_mysql -S 127.0.0.1:8000` instead.

| Username | Password | Permissions |
| --- | --- | --- |
| admin | admin123 | View, add, edit and delete |
| employee | employee123 | View, add and edit |

Products start empty. Choose a JPEG or PNG up to 2 MB when adding one. PHP creates `uploads/` on the first upload, so it needs write access to the project folder.
