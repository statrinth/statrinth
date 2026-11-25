let mode = localStorage.getItem('mode');

if (mode !== null) {
    if (mode === "dark") {
        enableDarkmode();
    } else if (mode == "light") {
        enableLightmode();
    }
}

function enableDarkmode() {
    document.body.classList.remove("light-mode");
    document.body.classList.add("dark-mode");
    localStorage.setItem('mode', 'dark');
}

function enableLightmode() {
    document.body.classList.remove("dark-mode");
    document.body.classList.add("light-mode");
    localStorage.setItem('mode', 'light');
}

function setModeToPreference() {
    localStorage.setItem('mode', "null");
    document.getElementById("background").classList.remove("light-mode");
    document.getElementById("background").classList.remove("dark-mode");
}

function toggleMode() {
    mode = localStorage.getItem('mode');
    console.log("Clicked Button");
    console.log(mode);
    if (mode === "null") { 
        console.log("It's null");
        // Get the user's preferred color scheme
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        
        // Override the opposite color
        if (darkModeQuery.matches) {
            console.log("Switching to light-mode");
            enableLightmode();
        } else {
            console.log("Switching to dark-mode");
            enableDarkmode();
        }
    } else {
        console.log("It's not null");
        const darkModeQuery = window.matchMedia('(prefers-color-scheme: dark)');
        
        if (mode === "dark") {
            // Set to light mode
            if (darkModeQuery.matches) {
                // Preferences is dark
                enableLightmode();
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