# Deploy

Statrinth is deployed to web hosting using FTP. The deployment is automated using GitHub Actions. The deployment workflow is defined in the `.github/workflows/deploy.yml` file.

Deploys to `/domains/statrinth.minecraftr.us/`'s `public_html` and `private_html` directories.

`public_html` must be initially set to permissions `rwxr-xr-x` (755). `private_html` must be initially set to permissions `rwxr-x----` (750). All other files must be set to permissions `rw-r--r--` (640). All folders and files must be owned by the FTP user.

Variables `${{ secrets.FTP_USERNAME }}` and `${{ secrets.FTP_PASSWORD }}` must be set in the repository's secrets.

Deployments only occur on pushes to the `main` branch, after a PR. The deployment workflow will not run on pull requests or other branches.

## Refresh Cron Output

To send refresh output to the configured Discord webhook instead of cron email, pipe both standard output and errors to `discord.php`, every 2 hours:

```sh
bash -o pipefail -c 'php /path/to/private_html/refresh.php only-errors 2>&1 | php /path/to/private_html/discord.php' >/dev/null
```
