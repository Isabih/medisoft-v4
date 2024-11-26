const webdriver = require('selenium-webdriver');
const chrome = require('selenium-webdriver/chrome');
const options = new chrome.Options().addArguments('--headless');
const driver = new webdriver.Builder()
    .forBrowser('chrome')
    .setChromeOptions(options)
    .build();

(async function example() {
  try {
    // Navigate to the starting page
    await driver.get('https://www.google.com');

    // Find the search box element and enter the search query
    const searchBox = await driver.findElement(webdriver.By.name('q'));
    await searchBox.sendKeys('Rwanda', webdriver.Key.RETURN);

    // Wait for the search results to load
    await driver.wait(webdriver.until.titleContains('Rwanda'), 5000);

    // Find the first search result and click on it
    const firstResult = await driver.findElement(webdriver.By.css('div.yuRUbf a'));
    await firstResult.click();

    await driver.wait(webdriver.until.titleContains('Rwanda'), 5000);

    // Get the URL of the current page after the redirection
    const currentUrl = await driver.getCurrentUrl();
    console.log('Current URL:', currentUrl);
  } finally {
    // Close the browser
    await driver.quit();
  }
})();
