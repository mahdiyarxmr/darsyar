
ALTER TABLE roles
ADD COLUMN display_name VARCHAR(150) NULL AFTER name_key,
ADD COLUMN description VARCHAR(255) NULL AFTER display_name,
ADD COLUMN base_role VARCHAR(50) DEFAULT 'vice_principal' AFTER description,
ADD COLUMN home_route VARCHAR(120) DEFAULT '/dashboard' AFTER base_role,
ADD COLUMN is_system TINYINT(1) NOT NULL DEFAULT 0 AFTER home_route,
ADD COLUMN updated_at DATETIME NULL AFTER created_at;
