let darkmode = localStorage.getItem('darkmode');

if (darkmode !== null) {
    if (darkmode === "active") {
        enableDarkmode();
    } else {
        disableDarkmode();
    }
}

function enableDarkmode() {
    document.body.classList.remove("light-mode");
    document.body.classList.add("dark-mode");
    localStorage.setItem('darkmode', 'active');
}

function disableDarkmode() {
    document.body.classList.remove("dark-mode");
    document.body.classList.add("light-mode");
    localStorage.setItem('darkmode', 'disabled');
}

function setModeToPreference() {
    localStorage.setItem('darkmode', null);
    document.getElementById("background").classList.remove("light-mode");
    document.getElementById("background").classList.remove("dark-mode");
}

function toggleMode() {
    darkmode = localStorage.getItem('darkmode');
    console.log("Clicked Button");
    console.log(darkmode);
    if (darkmode === null) { 
        // Get the user's preferred color scheme
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        
        if (darkModeQuery.matches) {
            disableDarkmode();
        } else {
            enableDarkmode();
        }
    } else {
        let m_class = document.getElementById("background").className;
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        
        if (darkmode === "active") {
            // Set to light mode
            if (darkModeQuery.matches) {
                // Preferences is dark
                disableDarkmode();
            } else {
                // Preferences is light
                setModeToPreference();
            }
        } else {
            // Set to dark mode
            if (darkModeQuery.matches) {
                // Preferences is dark
                setModeToPreference();
            } else {
                // Preferences is light
                enableDarkmode();
            }
        }
    }
}