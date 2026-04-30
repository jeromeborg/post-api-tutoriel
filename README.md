<p>A simple api controller with posts and authors to explain units test</p>
cp .env.example .env
#set FILESYSTEM_DISK=public
npm install && composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
