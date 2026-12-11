# Deploying a plugin build to the WordPress test environment

The test environment is a WordPress installation in a Docker container on
the OpenClaw host (pug.muisit.nl), reachable at `http://pug.muisit.nl:8088`
(WordPress admin user: `michiel`).

- Container: `memberdata-wordpress` (`wordpress:latest`, port `8088:80`,
  docker network `services`, bind-mounted `/var/www/html/wp-content` at
  `/opt/memberdata/wp-content`).
- Database: MariaDB container `mariadb` on the same network, database
  `memberdata`, user `memberdata`.

## 1. Build the plugin zip

Check out the branch you want to deploy and build the zip **from the branch
you want to deploy** (a plugin build contains a compiled front-end, so a
branch build is not the same as a release):

```bash
cd memberdata              # repository and branch
./build_plugin
```

This produces `memberdata-<version>.zip` in the repository root (e.g.
`memberdata-1.1.10.zip`). The version is read from `memberdata.php`; the
zip name is the plugin folder name plus that version.

## 2. Copy the zip to the test environment

The test environment runs on the same host as the build agent, so the zip
can be unpacked directly into the WordPress plugins directory:

```bash
sudo unzip -o memberdata-<version>.zip -d /opt/memberdata/wp-content/plugins/
sudo chown -R www-data:www-data /opt/memberdata/wp-content/plugins/memberdata
```

Unpacking replaces the existing plugin directory of that version. If the
version number changed, remove the old plugin directory first:

```bash
sudo rm -rf /opt/memberdata/wp-content/plugins/memberdata
```

## 3. (Re)activate the plugin

Use wp-cli against the running container (sharing the WordPress volumes and
pointing it at the `memberdata` database on the `services` docker network):

```bash
docker run --rm --network services --volumes-from memberdata-wordpress \
    -e WORDPRESS_DB_HOST=mariadb:3306 \
    -e WORDPRESS_DB_NAME=memberdata \
    -e WORDPRESS_DB_USER=memberdata \
    -e WORDPRESS_DB_PASSWORD='<db password>' \
    --entrypoint wp wordpress:cli plugin activate memberdata
```

Alternatively: log in as `michiel` at `http://pug.muisit.nl:8088/wp-admin`
and (re)activate the plugin via Plugins.

## Alternative: upload via the admin interface

Instead of unpacking, the zip can also be uploaded directly:
`http://pug.muisit.nl:8088/wp-admin/plugin-install.php` → *Upload Plugin* →
choose `memberdata-<version>.zip` → *Install* → *Replace current with
uploaded* → activate. This is the most convenient route when updating from
an older version.
