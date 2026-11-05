# Deploy

Statrinth is deployed to web hosting using FTP. The deployment is automated using GitHub Actions. The deployment workflow is defined in the `.github/workflows/deploy.yml` file.

Deploys to `/domains/statrinth.minecraftr.us/`.

`public_html` must be initially set to permissions `rwxr-xr-x` (755). All other folders must be set to permissions `rwxr-x----` (750). All other files must be set to permissions `rw-r--r--` (640). The `public_html` folder must be owned by the FTP user. All other folders and files must be owned by the FTP user.

Variables `${{ secrets.FTP_USERNAME }}` and `${{ secrets.FTP_PASSWORD }}` must be set in the repository's secrets.

Deployments only occur on pushes to the `main` branch, after a PR. The deployment workflow will not run on pull requests or other branches.
