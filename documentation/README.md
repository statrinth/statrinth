# Statrinth

![Statrinth Banner](/public_html/assets/img/banner.png)

## ITWS 1100 Fall 2026 Section 1, Team 2

### Team Members

- [@faisalnjs](https://github.com/faisalnjs) - Faisal Nageer
- [@JGuyCoder](https://github.com/JGuyCoder) - Josh Pankratz
- [@lourencojenna-oss](https://github.com/lourencojenna-oss) - Jenna Lourenco
- [@joasiy](https://github.com/joasiy) - Sophy Joasil

### Course

**Intro to IT & Web Science** - Fall 2026

## Resources

### Project

- [Website](https://statrinth.minecraftr.us/)
- [GitHub Repository](https://github.com/RPI-ITWS/itws1100-202609-01-team02)
- [Proposal](https://rpiexchange-my.sharepoint.com/:w:/g/personal/nageef_rpi_edu/IQDzsImj1_KhQ5zg0KNhUJ8ZAQ6z5JG7glyeFyJjaYCpLGE?e=A2lw9b)
- [Plan](https://rpiexchange-my.sharepoint.com/:w:/g/personal/nageef_rpi_edu/IQC_BUcURfOZR5wQ4JBeuCmgARWYcOTE-KDkYIJYvLlnK3c?e=Q8mBcn)
- [Structure](https://rpiexchange-my.sharepoint.com/:w:/g/personal/nageef_rpi_edu/IQBAIaC4EQvwSpsBnErYPXY9ATTjdLaWOpVo9hAfE7t1C4M?e=twZ9qr)
- [Design](https://www.figma.com/design/50GM2zKVBll1KUkZnJT8T0/Statrinth-Website?node-id=0-1&t=8AN0PjfBX5pZC4GU-1)
- [Presentation](https://rpiexchange-my.sharepoint.com/:p:/g/personal/nageef_rpi_edu/IQAR0BKnsEJBQb9cMv2X3PCaAWJiWxHeGmRYFNv4JUeecjU?e=jlqyGg)
- [Report](https://rpiexchange-my.sharepoint.com/:w:/g/personal/nageef_rpi_edu/IQAD6iunfEu7TpYHYoKfCdbJAScQXb6qFYDV8QrqcufdhDs?e=lySHgz)

### Modrinth API

- Search Projects: [operations/searchprojects](https://docs.modrinth.com/api/operations/searchprojects)
- Project Details: [operations/getproject](https://docs.modrinth.com/api/operations/getproject)
- Project Versions: [operations/getversion](https://docs.modrinth.com/api/operations/getversion)

## Installation

### Requirements

- PHP 8 with the `mysqli` extension, and a MySQL or MariaDB database.
- Apache with PHP, `mod_rewrite`, and permission to use the `.htaccess` file in `public_html`.
- Outbound internet access for the Modrinth data collector. The site also loads fonts, Lucide icons, and Chart.js from external services.

### Setup

1. Clone this repository and create a MySQL or MariaDB database and user.
2. Import the schema into the new database. For example:

   ```sh
   mysql -u YOUR_USER -p YOUR_DATABASE < private_html/data/statrinth_statrinth.sql
   ```

3. Copy `private_html/env.example.php` to `private_html/env.php` and set `$servername`, `$username`, `$password`, and `$dbname` to your database connection details. Set `$discord_webhook_url` if you intend to send refresh output to Discord. Keep this file private and out of version control.
4. Configure Apache to serve `public_html` as the web root, with `private_html` alongside it and outside the publicly accessible document root. Enable `mod_rewrite` and allow `.htaccess` overrides. Give the PHP/refresh process permission to write the status and lock files in `private_html`.
5. Run the data collector from the repository root:

   ```sh
   php private_html/refresh.php
   ```

   The initial collection may take time and requires access to the Modrinth API.Run it again later to collect another snapshot; change/delta-based statistics require at least two collections.

6. Open the configured site URL in a browser. For a local Apache setup, use the URL mapped to `public_html`.

## Using Statrinth

The home page shows popular Minecraft versions and their share of version-attributed downloads. Select **View statistics** to explore the statistics page, choose a preset or custom date range, and filter the table by version or collection time. Use the header controls to change the theme, read about the project, or view the latest sync status.

To update the data, run `php private_html/refresh.php` again or schedule it with your system scheduler. The refresh command supports `only-errors`, `skip-mod-intake`, and `skip-version-intake` arguments. It uses a lock to prevent overlapping runs. See [deployment instructions](documentation/DEPLOY.md) for an example of sending scheduled refresh output to Discord.
