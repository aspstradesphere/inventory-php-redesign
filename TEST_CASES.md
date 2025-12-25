# Quotation Module - Test Cases

## Test Case 1: Duplicate Quote Number Prevention
**Objective:** Verify that the system prevents duplicate quote numbers

**Steps:**
1. Navigate to Quotations → New Quote
2. Note the auto-generated quote number (e.g., APSS-QUO-0001)
3. Fill in customer and add at least one item
4. Save the quotation
5. Create another new quotation
6. Verify the quote number increments (e.g., APSS-QUO-0002)

**Expected Result:**
- Each quotation gets a unique sequential number
- No duplicate quote number errors
- System skips any existing numbers and finds next available

**Status:** ✅ FIXED - Added uniqueness check in getNextQuoteNo()

---

## Test Case 2: Dropdown Menu Width - Quotations List
**Objective:** Verify status change dropdown menu is wider for better readability

**Steps:**
1. Navigate to Quotations list page
2. Locate a quotation with available status transitions
3. Click the status change dropdown (⟳ icon)
4. Observe the dropdown menu width

**Expected Result:**
- Dropdown menu should be at least 200px wide
- Text should not be truncated
- Options should be easily readable

**Status:** ✅ FIXED - Added CSS: `.dropdown-menu { min-width: 200px !important; }`

---

## Test Case 3: Item Dropdown Width - Quotation Form
**Objective:** Verify item selection dropdown is wider

**Steps:**
1. Navigate to Quotations → New Quote
2. Click "Add Item" button
3. Click on the Item dropdown
4. Observe the dropdown width and item display

**Expected Result:**
- Item column should be 28% width (increased from 22%)
- Item codes and names should be clearly visible
- Stock availability shown in parentheses

**Status:** ✅ IMPLEMENTED - Column width increased to 28%

---

## Test Case 4: Stock Availability Display
**Objective:** Verify real-time stock availability is shown when item is selected

**Steps:**
1. Navigate to Quotations → New Quote
2. Add a new line item
3. Select an item from the dropdown
4. Observe the information displayed below the quantity field

**Expected Result:**
- Stock availability appears as: "📦 Available: XX"
- Updates immediately when item is selected
- Shows accurate available stock (Total - Hold - Freeze)

**Status:** ✅ IMPLEMENTED

---

## Test Case 5: Insufficient Stock Validation - Client Side
**Objective:** Verify client-side validation warns about insufficient stock

**Steps:**
1. Navigate to Quotations → New Quote
2. Select customer
3. Add an item with known stock (e.g., 50 units available)
4. Enter quantity greater than available (e.g., 100)
5. Observe the visual feedback

**Expected Result:**
- Quantity field gets red border
- Warning message appears: "⚠️ Insufficient stock! Available: 50"
- Message is displayed in red color
- User can still see the form but is warned

**Status:** ✅ IMPLEMENTED

---

## Test Case 6: Insufficient Stock Validation - Form Submission
**Objective:** Verify form submission is prevented when stock is insufficient

**Steps:**
1. Navigate to Quotations → New Quote
2. Fill in customer details
3. Add an item with quantity exceeding available stock
4. Click "Save Quotation" button
5. Observe the result

**Expected Result:**
- Form submission is prevented
- Alert dialog appears with message:
  ```
  Insufficient stock for the following items:
  
  ITEM-0001 - Product Name: Requested 100, Available 50
  
  Please adjust quantities or remove items.
  ```
- Form data is retained
- User can correct the quantities

**Status:** ✅ IMPLEMENTED - JavaScript validation in validateForm()

---

## Test Case 7: Insufficient Stock Validation - Server Side
**Objective:** Verify server-side validation prevents saving with insufficient stock

**Steps:**
1. Navigate to Quotations → New Quote
2. Use browser dev tools to disable JavaScript
3. Fill in form with quantity exceeding stock
4. Submit the form
5. Observe the error message

**Expected Result:**
- Server rejects the submission
- Error message displayed at top of form:
  ```
  ⚠️ Error Saving Quotation
  Insufficient stock for:
  - ITEM-0001: Requested 100, Available 50
  ```
- Form data is preserved for correction
- User can adjust and resubmit

**Status:** ✅ IMPLEMENTED - Server-side validation in QuotationModel

---

## Test Case 8: Stock Reservation on Quotation Creation
**Objective:** Verify stock is reserved when quotation is created

**Steps:**
1. Check current available stock for an item (e.g., 100 units)
2. Create a quotation for 10 units of that item
3. Save the quotation
4. Navigate to Stock Details page
5. Check the stock breakdown for that item

**Expected Result:**
- Total stock: 100
- On Hold: 10 (yellow badge)
- Available: 90
- Reservation linked to the quotation

**Status:** ✅ IMPLEMENTED

---

## Test Case 9: Stock Status Transition - WON
**Objective:** Verify stock is frozen when quotation status changes to WON

**Steps:**
1. Create a quotation with status SHARED
2. Change status to FINAL
3. Change status to WON
4. Navigate to Stock Details page
5. Check the reservation status

**Expected Result:**
- Reservation status changes from HOLD to FREEZE
- Stock Details page shows item in "Frozen" column (blue badge)
- Quotation becomes locked and cannot be edited
- Stock cannot be released

**Status:** ✅ IMPLEMENTED

---

## Test Case 10: Stock Status Transition - LOST
**Objective:** Verify stock is released when quotation status changes to LOST

**Steps:**
1. Create a quotation with 10 units (Available stock reduces by 10)
2. Note the available stock
3. Change quotation status to LOST
4. Check Stock Details page
5. Verify available stock

**Expected Result:**
- Reservation status changes to RELEASED
- Available stock increases by 10 (stock released)
- Reservation row removed from active reservations
- Stock becomes available for new quotations

**Status:** ✅ IMPLEMENTED

---

## Test Case 11: Multiple Quotations - Stock Calculation
**Objective:** Verify available stock is correctly calculated with multiple quotations

**Steps:**
1. Item has 100 units total stock
2. Create Quotation A: 20 units (SHARED status)
3. Create Quotation B: 30 units (SHARED status)
4. Check available stock

**Expected Result:**
- Total: 100
- On Hold: 50 (20 + 30)
- Available: 50
- Cannot create quotation for more than 50 units

**Status:** ✅ IMPLEMENTED

---

## Test Case 12: Edit Quotation - Stock Reallocation
**Objective:** Verify stock reservations update when quotation is edited

**Steps:**
1. Create quotation with 10 units of Item A
2. Edit the quotation
3. Change quantity to 20 units
4. Save the quotation
5. Check stock reservations

**Expected Result:**
- Old reservation (10 units) is deleted
- New reservation (20 units) is created
- Available stock updates accordingly
- Validation prevents editing if new quantity exceeds available stock

**Status:** ✅ IMPLEMENTED

---

## Test Case 13: Error Message Formatting
**Objective:** Verify error messages are clearly displayed and formatted

**Steps:**
1. Try to create quotation with insufficient stock
2. Observe the error message display

**Expected Result:**
- Error appears in red alert box at top of form
- Icon (⚠️) is displayed
- Heading: "Error Saving Quotation"
- Error details are clearly formatted with line breaks
- Close button (×) is available
- Error is dismissible

**Status:** ✅ IMPLEMENTED

---

## Test Case 14: Stock Details Page - Color Coding
**Objective:** Verify stock details page shows proper color coding

**Steps:**
1. Navigate to Stock Details page
2. Observe the table columns and data

**Expected Result:**
- "On Hold" column has yellow/warning background
- "Frozen" column has blue/info background
- "Available" column has green/success background
- HOLD reservations shown with yellow badge
- FREEZE reservations shown with blue badge
- Numbers are properly formatted with 2 decimal places

**Status:** ✅ IMPLEMENTED

---

## Test Case 15: Quantity Column Width
**Objective:** Verify quantity column is wider for better usability

**Steps:**
1. Navigate to Quotations → New Quote
2. Add multiple line items
3. Observe the quantity input field width

**Expected Result:**
- Quantity column width is 10% (increased from 7%)
- Input field is easier to use
- Stock availability message fits properly below

**Status:** ✅ IMPLEMENTED

---

## Known Issues & Limitations

1. **Browser Compatibility:** Tested on modern browsers (Chrome, Firefox, Edge)
2. **Decimal Quantities:** System supports up to 3 decimal places for quantities
3. **Concurrent Edits:** No locking mechanism for simultaneous edits by multiple users
4. **Stock Sync:** Real-time stock updates require page refresh

---

## Regression Tests

### RT-1: Existing Quotations
- Verify existing quotations still display correctly
- Check that migration created proper reservations
- Confirm status transitions work for old quotations

### RT-2: Other Modules
- Verify Purchase module still works
- Check Sales/Export invoice module
- Confirm Stock movements are not affected

### RT-3: Database Integrity
- Verify foreign key constraints work
- Check cascade deletes function properly
- Confirm no orphaned reservation records
