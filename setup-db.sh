#!/bin/bash
# Run: ./setup-db.sh
# Or with password: mysql -u root -p < schema.sql
echo "Setting up MySQL database..."
mysql -u root -p < schema.sql
echo "Done. If you saw errors, ensure MySQL is running and credentials in config/db.php are correct."
