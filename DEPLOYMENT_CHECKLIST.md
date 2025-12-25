# Hostinger Deployment Checklist

## Before Upload

- [ ] Backup current SQLite database (if migrating data)
- [ ] Test all functionality locally
- [ ] Note down all database credentials

## Hostinger Setup

- [ ] Create MySQL database in Hostinger panel
- [ ] Note database credentials:
  - Database name: ________________
  - Username: ________________
  - Password: ________________
  - Host: ________________ (usually localhost)

## File Preparation

- [ ] Rename `src/Database_MySQL.php` to `src/Database.php`
- [ ] Update database credentials in `Database.php`
- [ ] Verify `.htaccess` file is in `public` folder
- [ ] Check all asset paths are relative

## Upload Files

### Via File Manager
- [ ] Upload `public` folder contents to `public_html`
- [ ] Create `src` folder in root (outside public_html)
- [ ] Upload `src` files
- [ ] Create `templates` folder in root
- [ ] Upload `templates` files
- [ ] Create `sql` folder in root
- [ ] Upload `sql` files

### Set Permissions
- [ ] Folders: 755
- [ ] PHP files: 644
- [ ] .htaccess: 644

## Database Import

- [ ] Access phpMyAdmin from Hostinger
- [ ] Select your database
- [ ] Import `sql/setup_mysql.sql`
- [ ] Verify all tables created

## Configuration

- [ ] Test database connection
- [ ] Upload company logos to `public_html/assets/images/`
- [ ] Verify paths in `public/index.php`

## Testing

- [ ] Visit your domain
- [ ] Test homepage loads
- [ ] Test navigation links
- [ ] Create test item
- [ ] Create test customer
- [ ] Create test invoice
- [ ] Generate PDF
- [ ] Test responsive design

## Post-Deployment

- [ ] Enable HTTPS/SSL
- [ ] Set up regular backups
- [ ] Monitor error logs
- [ ] Remove test data

## Troubleshooting

If you encounter errors:
1. Check error logs in Hostinger panel
2. Verify database credentials
3. Check file permissions
4. Ensure PHP version is 8.0+
5. Contact Hostinger support if needed
