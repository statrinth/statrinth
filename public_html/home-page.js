function toggleMode() {
    let m_class = document.getElementById("background").className;

    if (m_class === "light-mode") {
        m_class = "dark-mode";
    } else {
        m_class = "light-mode";
    }
    document.getElementById("background").className = m_class;
}