-- Used only by Docker Compose: gives the app user access to the marketplace database.
GRANT ALL PRIVILEGES ON marketplace_universitario.* TO 'marketplace'@'%';
FLUSH PRIVILEGES;
