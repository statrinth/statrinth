## Deployint team repo to our own Azure servers

Since we already have our github ssh keys set up in our azure servers, deploying our team repo on our own Azure servers is a simple process.
***
- First, we cd to the filder outside of our iit folder. 
- Then as the user with our github keys (www-data) we clone the repo into a new folder called statrinth.
  "sudo -u www-data git clone git@github.com:RPI-ITWS/itws1100-202609-01-team02.git statrinth"
- The repo is now cloned 'next’ to our iit folders on our servers.