.PHONY: run test install clean

# Install dependencies
install:
	composer install

# Run the server
run:
	php -S localhost:8000 public/index.php

# Run all tests
test:
	vendor/bin/phpunit

# Clean
clean:
	rm -rf vendor/ .phpunit.result.cache
