import time
from datetime import date, timedelta
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select, WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE = 'http://localhost/app'

@pytest.fixture
def driver():
    d = webdriver.Firefox()
    d.maximize_window()
    d.set_page_load_timeout(20)
    d.get(f'{BASE}/login.php')
    d.find_element(By.NAME, 'username').send_keys('admin')
    d.find_element(By.NAME, 'password').send_keys('admin123')
    d.find_element(By.XPATH, "//button[@type='submit']").click()
    WebDriverWait(d, 10).until(EC.url_contains('/dashboard.php'))
    yield d
    d.quit()

def wait(d, sec=10): return WebDriverWait(d, sec)

def text_ok(d, text): assert text.lower() in d.page_source.lower()

def go(d, path, expected=None):
    d.get(f'{BASE}/{path}')
    if expected: text_ok(d, expected)

def click_link(d, href_part):
    a = wait(d).until(EC.element_to_be_clickable((By.XPATH, f"//a[contains(@href, '{href_part}')]") ))
    a.click()
    wait(d).until(lambda x: x.execute_script('return document.readyState') == 'complete')

def first_value(d, name):
    s = Select(d.find_element(By.NAME, name))
    for o in s.options:
        if o.get_attribute('value'):
            return o.get_attribute('value')
    raise AssertionError(f'No option for {name}')

def create_customer(d):
    stamp = str(int(time.time()*1000000))
    name = f'Auto100 Customer {stamp}'
    go(d, 'customers/add.php', 'Add Customer')
    d.find_element(By.NAME,'name').send_keys(name)
    d.find_element(By.NAME,'phone').send_keys('077' + stamp[-7:])
    d.find_element(By.NAME,'email').send_keys(f'auto{stamp}@example.com')
    d.find_element(By.NAME,'address').send_keys('Automation Test Address')
    d.find_element(By.XPATH,"//button[contains(.,'Save Customer')]").click()
    wait(d).until(lambda x: name in x.page_source)
    return name

def delete_customer(d, name):
    go(d,'customers/index.php')
    row = wait(d).until(EC.presence_of_element_located((By.XPATH,f"//tr[td[contains(.,\"{name}\")]]")))
    row.find_element(By.XPATH,".//a[contains(@href,'delete.php')]").click()
    wait(d).until(EC.alert_is_present()).accept()
    wait(d).until(lambda x: name not in x.page_source)

def create_booking(d):
    customer = create_customer(d)
    go(d,'bookings/add.php','Create New Booking')
    cs = Select(d.find_element(By.NAME,'customer_id'))
    for o in cs.options:
        if customer in o.text:
            cs.select_by_value(o.get_attribute('value')); break
    ps = Select(d.find_element(By.NAME,'package_id')); ps.select_by_value(first_value(d,'package_id'))
    d.find_element(By.NAME,'booking_date').send_keys((date.today()+timedelta(days=10)).isoformat())
    d.find_element(By.NAME,'booking_time').send_keys('10:30')
    location = f'Auto100 Location {int(time.time()*1000000)}'
    d.find_element(By.NAME,'location').send_keys(location)
    d.find_element(By.XPATH,"//button[contains(.,'Create Booking')]").click()
    wait(d).until(lambda x: location in x.page_source)
    return customer, location

# 1-10 Authentication and session

def test_001_login_page_loads(driver): go(driver,'login.php','Light Studios')
def test_002_dashboard_loads_after_admin_login(driver): go(driver,'dashboard.php','Dashboard')
def test_003_admin_username_visible(driver): text_ok(driver,'admin')
def test_004_logout_link_exists(driver): assert driver.find_elements(By.XPATH,"//a[contains(@href,'logout.php')]")
def test_005_packages_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/packages/index.php'); assert '/login.php' in driver.current_url
def test_006_customers_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/customers/index.php'); assert '/login.php' in driver.current_url
def test_007_bookings_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/bookings/index.php'); assert '/login.php' in driver.current_url
def test_008_inventory_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/inventory/index.php'); assert '/login.php' in driver.current_url
def test_009_billing_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/finance/billing/index.php'); assert '/login.php' in driver.current_url
def test_010_enquiries_requires_login(driver):
    driver.get(f'{BASE}/logout.php'); driver.get(f'{BASE}/finance/enquiries/index.php'); assert '/login.php' in driver.current_url

# 11-25 navigation/pages
PAGES = [
 ('index.php','Light Studios'),('packages/index.php','Photoshoot Packages'),('packages/add.php','Add New Photoshoot Package'),
 ('customers/index.php','Customers'),('customers/add.php','Add Customer'),('bookings/index.php','Bookings'),('bookings/add.php','Create New Booking'),
 ('inventory/index.php','Equipment Inventory'),('inventory/add.php','Add Equipment'),('finance/enquiries/index.php','Customer Enquiries'),
 ('finance/enquiries/add.php','Record Customer Enquiry'),('finance/billing/index.php','Billing / Invoices'),('dashboard.php','Dashboard'),('profile.html','My Profile'),('public-site/index.html','Light Studios')]

def _page_test(path, expected):
    def f(driver): go(driver,path,expected)
    return f
for i,(path,expected) in enumerate(PAGES,11):
    globals()[f'test_{i:03d}_page_{path.replace("/","_").replace(".php","").replace(".html","")}'] = _page_test(path,expected)

# 26-40 package checks

def test_026_package_add_form_has_name(driver): go(driver,'packages/add.php'); assert driver.find_element(By.NAME,'name')
def test_027_package_add_form_has_price(driver): go(driver,'packages/add.php'); assert driver.find_element(By.NAME,'price')
def test_028_package_add_form_has_duration(driver): go(driver,'packages/add.php'); assert driver.find_element(By.NAME,'duration')
def test_029_package_add_save_button(driver): go(driver,'packages/add.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Save Package')]")
def test_030_package_print_report_link(driver): go(driver,'packages/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'print_report.php')]")
def test_031_package_edit_links_exist(driver): go(driver,'packages/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'edit.php')]")
def test_032_package_status_toggle_links_exist(driver): go(driver,'packages/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'toggle_status.php')]")
def test_033_package_delete_links_exist(driver): go(driver,'packages/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'delete.php')]")
def test_034_package_add_crud(driver):
    stamp=str(int(time.time()*1000000)); name=f'Auto Package {stamp}'; go(driver,'packages/add.php'); driver.find_element(By.NAME,'name').send_keys(name); driver.find_element(By.NAME,'price').send_keys('12345'); driver.find_element(By.NAME,'duration').send_keys('2 hours'); driver.find_element(By.XPATH,"//button[contains(.,'Save Package')]").click(); wait(driver).until(lambda d:name in d.page_source); assert name in driver.page_source
def test_035_package_index_has_package_rows(driver): go(driver,'packages/index.php'); assert len(driver.find_elements(By.CSS_SELECTOR,'table tbody tr')) >= 1
def test_036_package_edit_page_opens(driver): go(driver,'packages/index.php'); click_link(driver,'edit.php'); text_ok(driver,'Update Package Details')
def test_037_package_toggle_page_endpoint_present(driver): go(driver,'packages/index.php'); assert 'toggle_status.php' in driver.page_source
def test_038_package_delete_confirmation_present(driver): go(driver,'packages/index.php'); assert 'confirm' in driver.page_source.lower()
def test_039_package_report_page(driver): go(driver,'packages/print_report.php','Package List')
def test_040_package_fields_have_required_attribute(driver):
    go(driver,'packages/add.php');
    for n in ['name','price','duration']: assert driver.find_element(By.NAME,n).get_attribute('required') is not None

# 41-55 customer checks

def test_041_customer_name_field(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'name')
def test_042_customer_phone_field(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'phone')
def test_043_customer_email_field(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'email')
def test_044_customer_address_field(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'address')
def test_045_customer_image_field(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'reference_image')
def test_046_customer_save_button(driver): go(driver,'customers/add.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Save Customer')]")
def test_047_customer_print_report(driver): go(driver,'customers/print_report.php','Customer List')
def test_048_customer_edit_links(driver): go(driver,'customers/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'edit.php')]")
def test_049_customer_delete_links(driver): go(driver,'customers/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'delete.php')]")
def test_050_customer_add_crud(driver):
    name=create_customer(driver); assert name in driver.page_source; delete_customer(driver,name)
def test_051_customer_index_has_rows(driver): go(driver,'customers/index.php'); assert len(driver.find_elements(By.CSS_SELECTOR,'table tbody tr')) >= 1
def test_052_customer_edit_page_opens(driver): go(driver,'customers/index.php'); click_link(driver,'edit.php'); text_ok(driver,'Update Customer Details')
def test_053_customer_edit_has_save_changes(driver): go(driver,'customers/index.php'); click_link(driver,'edit.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Save Changes')]")
def test_054_customer_form_required_name_phone(driver): go(driver,'customers/add.php'); assert driver.find_element(By.NAME,'name').get_attribute('required') is not None; assert driver.find_element(By.NAME,'phone').get_attribute('required') is not None
def test_055_customer_add_cancel_link(driver): go(driver,'customers/add.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'index.php') and contains(.,'Cancel')]")

# 56-70 bookings

def test_056_booking_customer_select(driver): go(driver,'bookings/add.php'); assert driver.find_element(By.NAME,'customer_id')
def test_057_booking_package_select(driver): go(driver,'bookings/add.php'); assert driver.find_element(By.NAME,'package_id')
def test_058_booking_date_field(driver): go(driver,'bookings/add.php'); assert driver.find_element(By.NAME,'booking_date')
def test_059_booking_time_field(driver): go(driver,'bookings/add.php'); assert driver.find_element(By.NAME,'booking_time')
def test_060_booking_location_field(driver): go(driver,'bookings/add.php'); assert driver.find_element(By.NAME,'location')
def test_061_booking_create_button(driver): go(driver,'bookings/add.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Create Booking')]")
def test_062_booking_print_report(driver): go(driver,'bookings/print_report.php','Booking List')
def test_063_booking_edit_links(driver): go(driver,'bookings/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'edit.php')]")
def test_064_booking_assign_links(driver): go(driver,'bookings/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'assign.php')]")
def test_065_booking_cancel_links(driver): go(driver,'bookings/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'cancel.php')]")
def test_066_booking_complete_links(driver): go(driver,'bookings/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'complete.php')]")
def test_067_booking_create_crud(driver):
    customer,location=create_booking(driver); assert location in driver.page_source; delete_customer(driver,customer)
def test_068_booking_edit_page_opens(driver): go(driver,'bookings/index.php'); click_link(driver,'edit.php'); text_ok(driver,'Reschedule / Update Booking')
def test_069_booking_assign_page_opens(driver): go(driver,'bookings/index.php'); click_link(driver,'assign.php'); text_ok(driver,'Assign Photographer')
def test_070_booking_table_exists(driver): go(driver,'bookings/index.php'); assert driver.find_elements(By.CSS_SELECTOR,'table')

# 71-85 billing and enquiries

def test_071_billing_heading(driver): go(driver,'finance/billing/index.php','Billing / Invoices')
def test_072_billing_print_report(driver): go(driver,'finance/billing/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'print_report.php')]")
def test_073_billing_generate_invoice_links(driver): go(driver,'finance/billing/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'generate_invoice.php')]") or 'No bookings awaiting invoice' in driver.page_source
def test_074_billing_discount_links(driver): go(driver,'finance/billing/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'apply_discount.php')]") or 'No invoices found' in driver.page_source
def test_075_billing_payment_links(driver): go(driver,'finance/billing/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'update_payment.php')]") or 'No invoices found' in driver.page_source
def test_076_billing_report_page(driver): go(driver,'finance/billing/print_report.php','Invoice List')
def test_077_enquiry_heading(driver): go(driver,'finance/enquiries/index.php','Customer Enquiries')
def test_078_enquiry_add_button(driver): go(driver,'finance/enquiries/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'add.php')]")
def test_079_enquiry_add_fields(driver):
    go(driver,'finance/enquiries/add.php');
    for n in ['customer_name','phone','email','message']: assert driver.find_element(By.NAME,n)
def test_080_enquiry_save_button(driver): go(driver,'finance/enquiries/add.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Save Enquiry')]")
def test_081_enquiry_status_links(driver): go(driver,'finance/enquiries/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'update_status.php')]") or 'No enquiries' in driver.page_source
def test_082_enquiry_notify_links(driver): go(driver,'finance/enquiries/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'notify.php')]") or 'No enquiries' in driver.page_source
def test_083_enquiry_delete_links(driver): go(driver,'finance/enquiries/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'delete.php')]") or 'No enquiries' in driver.page_source
def test_084_enquiry_status_form(driver):
    go(driver,'finance/enquiries/index.php'); links=driver.find_elements(By.XPATH,"//a[contains(@href,'update_status.php')]");
    if not links: pytest.skip('No enquiry records available')
    links[0].click(); wait(driver).until(lambda d:'Update Enquiry Status' in d.page_source); assert driver.find_element(By.NAME,'status')
def test_085_enquiry_table(driver): go(driver,'finance/enquiries/index.php'); assert driver.find_elements(By.CSS_SELECTOR,'table')

# 86-95 inventory

def test_086_inventory_heading(driver): go(driver,'inventory/index.php','Equipment Inventory')
def test_087_inventory_add_button(driver): go(driver,'inventory/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'add.php')]")
def test_088_inventory_name_field(driver): go(driver,'inventory/add.php'); assert driver.find_element(By.NAME,'name')
def test_089_inventory_type_field(driver): go(driver,'inventory/add.php'); assert driver.find_element(By.NAME,'type')
def test_090_inventory_save_button(driver): go(driver,'inventory/add.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'Save Equipment')]")
def test_091_inventory_status_links(driver): go(driver,'inventory/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'update_status.php')]")
def test_092_inventory_history_link(driver): go(driver,'inventory/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'history.php')]") or 'History' in driver.page_source
def test_093_inventory_print_report(driver): go(driver,'inventory/index.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'print_report.php')]")
def test_094_inventory_report_page(driver): go(driver,'inventory/print_report.php','Equipment List')
def test_095_inventory_add_crud(driver):
    stamp=str(int(time.time()*1000000)); name=f'Auto Equipment {stamp}'; go(driver,'inventory/add.php'); driver.find_element(By.NAME,'name').send_keys(name); Select(driver.find_element(By.NAME,'type')).select_by_value('camera'); driver.find_element(By.XPATH,"//button[contains(.,'Save Equipment')]").click(); wait(driver).until(lambda d:name in d.page_source); assert name in driver.page_source

# 96-100 dashboard/public/report

def test_096_dashboard_month_filter(driver): go(driver,'dashboard.php','Income month'); assert driver.find_element(By.NAME,'month')
def test_097_dashboard_view_button(driver): go(driver,'dashboard.php'); assert driver.find_elements(By.XPATH,"//button[contains(.,'View')]")
def test_098_monthly_report_link(driver): go(driver,'dashboard.php'); assert driver.find_elements(By.XPATH,"//a[contains(@href,'monthly_report.php')]")
def test_099_monthly_report_opens(driver): go(driver,'monthly_report.php','Monthly')
def test_100_public_site_has_booking_section(driver): go(driver,'public-site/index.html','BOOK YOUR APPOINTMENT')
