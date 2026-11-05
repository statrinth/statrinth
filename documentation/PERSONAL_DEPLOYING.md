# Deploying team repo to our own Azure servers

Since we already have our GitHub SSH keys set up on our Azure servers, deploying our team repo on our own Azure servers is a simple process.

Josh & Jenna

- First, we `cd` to the folder outside of our `iit` folder.
- Then as the user with our GitHub keys (`www-data`) we clone the repo into a new folder called `statrinth`.
  `sudo -u www-data git clone git@github.com:RPI-ITWS/itws1100-202609-01-team02.git statrinth`
- The repo is now cloned 'next' to our `iit` folders on our servers.

Faisal

- `cd`ed to `/var/www/html`.
- Cloned the project repository into `statrinth-repo` as `www-data`.
- Created a symlink from `/var/www/html/statrinth-repo/public_html` to `/var/www/html/statrinth`.
