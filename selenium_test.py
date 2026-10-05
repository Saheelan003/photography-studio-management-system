from selenium import webdriver
from selenium.webdriver.common.by import By

driver = webdriver.Firefox()

# Open Photoshoot Packages page
driver.get("http://localhost/app/packages/index.php")

driver.maximize_window()

# Check page title
print("Page Title:", driver.title)

# Check Photoshoot Packages heading
heading = driver.find_element(
    By.XPATH, "//h1[contains(text(), 'Photoshoot Packages')]"
)

if heading.is_displayed():
    print("TEST PASSED: Photoshoot Packages page opened successfully")
else:
    print("TEST FAILED: Photoshoot Packages heading not found")

# Keep Firefox open
input("Press Enter to close Firefox...")
driver.quit()