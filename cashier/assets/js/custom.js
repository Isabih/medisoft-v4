// assets/js/custom.js

/**
 * custom.js
 *
 * Provides interactivity for toggling the sidebar, mobile menu, and dropdown menus.
 * Uses pure vanilla JavaScript with smooth transitions and modular functions.
 *
 * @author 
 * @version 1.0
 */

document.addEventListener("DOMContentLoaded", function () {
  // State variables
  let sidebarOpen = false;
  let menuOpen = false;
  let dropdownOpen = false;

  // Grab elements by their IDs
  const sidebarToggleButton = document.getElementById("sidebarToggleButton");
  const sidebarOverlay = document.getElementById("sidebarOverlay");
  const sidebar = document.querySelector("aside.sidebar");
  const menuToggleButton = document.getElementById("menuToggleButton"); // if a mobile menu toggle exists
  const mobileMenu = document.getElementById("mobileMenu"); // container for mobile menu if any
  const dropdownToggleButton = document.getElementById("dropdownToggleButton");
  const dropdownMenu = document.getElementById("dropdownMenu");

  // Add smooth transition to sidebar and overlay by default
  if (sidebar) {
    sidebar.style.transition = "transform 0.3s ease-in-out";
  }
  if (sidebarOverlay) {
    sidebarOverlay.style.transition = "opacity 0.3s ease-in-out";
  }

  /**
   * Toggles the sidebar open or closed.
   *
   * When open:
   * - Removes "-translate-x-full" and adds "translate-x-0".
   * - Replaces width utility class "w-[290px]" with "lg:w-[90px]".
   * - Shows the sidebar overlay.
   *
   * When closed:
   * - Reverts the class changes and hides the overlay.
   *
   * @param {boolean} open - True to open the sidebar; false to close.
   */
  function toggleSidebar(open) {
    if (sidebar) {
      if (open) {
        // Open sidebar: adjust transform and width classes
        sidebar.classList.remove("-translate-x-full");
        sidebar.classList.add("translate-x-0");

        // Remove larger width and add narrower width for large screens
        sidebar.classList.remove("w-[290px]");
        sidebar.classList.add("lg:w-[90px]");

        // Show overlay if available
        if (sidebarOverlay) {
          sidebarOverlay.style.display = "block";
          sidebarOverlay.style.opacity = 1;
        }
      } else {
        // Close sidebar: revert transform classes
        sidebar.classList.remove("translate-x-0");
        sidebar.classList.add("-translate-x-full");

        // Revert the width classes to original if necessary
        sidebar.classList.remove("lg:w-[90px]");
        sidebar.classList.add("w-[290px]");

        // Hide overlay if available
        if (sidebarOverlay) {
          sidebarOverlay.style.opacity = 0;
          setTimeout(() => {
            sidebarOverlay.style.display = "none";
          }, 300); // match the CSS transition duration
        }
      }
    }
  }

  // Sidebar toggle button event listener
  if (sidebarToggleButton) {
    sidebarToggleButton.addEventListener("click", function (event) {
      event.stopPropagation();
      sidebarOpen = !sidebarOpen;
      toggleSidebar(sidebarOpen);
    });
  }

  // Click on overlay closes sidebar automatically
  if (sidebarOverlay) {
    sidebarOverlay.addEventListener("click", function () {
      sidebarOpen = false;
      toggleSidebar(false);
    });
  }

  /**
   * Toggles a mobile menu (if it exists)
   *
   * @param {boolean} open - True to show; false to hide.
   */
  function toggleMenu(open) {
    if (mobileMenu) {
      mobileMenu.style.display = open ? "block" : "none";
      mobileMenu.style.transition = "opacity 0.3s ease-in-out";
      mobileMenu.style.opacity = open ? 1 : 0;
    }
  }

  // Mobile menu toggle (if button exists)
  if (menuToggleButton) {
    menuToggleButton.addEventListener("click", function () {
      menuOpen = !menuOpen;
      toggleMenu(menuOpen);
    });
  }

  /**
   * Toggles a dropdown menu.
   *
   * @param {boolean} open - True to open; false to close.
   */
  function toggleDropdown(open) {
    if (dropdownMenu) {
      dropdownMenu.style.display = open ? "block" : "none";
      dropdownMenu.style.transition = "opacity 0.3s ease-in-out";
      dropdownMenu.style.opacity = open ? 1 : 0;
    }
  }

  // Dropdown toggle button event listener
  if (dropdownToggleButton) {
    dropdownToggleButton.addEventListener("click", function (event) {
      event.stopPropagation();
      dropdownOpen = !dropdownOpen;
      toggleDropdown(dropdownOpen);
    });
  }

  // Hide dropdown if user clicks outside of it.
  document.addEventListener("click", function (event) {
    if (dropdownOpen && dropdownMenu && !dropdownMenu.contains(event.target) &&
      dropdownToggleButton && !dropdownToggleButton.contains(event.target)) {
      dropdownOpen = false;
      toggleDropdown(false);
    }
  });
});
