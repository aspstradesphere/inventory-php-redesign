# Inventory Reservation System - Complete Guide

## Overview
The inventory reservation system automatically manages stock when quotations are created and their status changes.

---

## Backend Files

### 1. **InventoryReservationModel.php**
**Location:** `src/InventoryReservationModel.php`

**Key Methods:**

| Method | Line | Purpose |
|--------|------|---------|
| `reserveStock()` | 17 | Creates HOLD reservation when quotation is created |
| `freezeReservationsByQuote()` | 32 | Changes HOLD → FREEZE when quotation status = WON |
| `releaseReservationsByQuote()` | 45 | Changes to RELEASED when quotation status = LOST |
| `getAvailableStock()` | 58 | Calculates: Total Stock - (HOLD + FREEZE) |
| `getStockBreakdown()` | 80 | Returns total, hold, freeze, available for an item |
| `getReservationsByItem()` | 107 | Gets all reservations for a specific item |
| `validateStockAvailability()` | 166 | Validates before saving quotation |

### 2. **QuotationModel.php Integration**
**Location:** `src/QuotationModel.php`

The QuotationModel uses InventoryReservationModel in these methods:

**createQuotation()** (around line 64-128):
```php
// 1. Validate stock availability BEFORE creating quotation
$reservationModel = new InventoryReservationModel();
$stockErrors = $reservationModel->validateStockAvailability($lines);

if (!empty($stockErrors)) {
    // Throw exception with detailed error message
}

// 2. After creating quotation lines, reserve stock
foreach ($lines as $line) {
    $reservationModel->reserveStock($lineId, $itemId, $quantity);
}
```

**updateStatus()** (around line 130-159):
```php
// When status changes to WON
if ($status === 'WON') {
    $reservationModel->freezeReservationsByQuote($id);
}

// When status changes to LOST
if ($status === 'LOST') {
    $reservationModel->releaseReservationsByQuote($id);
}
```

**updateQuotation()** (around line 230-309):
```php
// 1. Validate stock before updating
$stockErrors = $reservationModel->validateStockAvailability($lines);

// 2. Delete old reservations (CASCADE)
// 3. Create new reservations with updated quantities
```

---

## Database Table

### **stock_reservations**
**Location:** `sql/stock_reservations.sql`

**Schema:**
```sql
CREATE TABLE stock_reservations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    quotation_line_id BIGINT NOT NULL,
    item_id INT NOT NULL,
    quantity DECIMAL(18, 3) NOT NULL,
    reservation_status ENUM('HOLD', 'FREEZE', 'RELEASED'),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (quotation_line_id) REFERENCES quotation_lines(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id)
);
```

**To view the table data:**
```sql
SELECT * FROM stock_reservations;
```

---

## How to View Reservations

### **Method 1: Stock Details Page (UI)**

**File:** `templates/stock_details.php`

**How to access:**
1. Add this link to your navigation menu in `public/index.php`:
```php
<li class="nav-item">
    <a class="nav-link" href="index.php?page=stock_details">
        <i class="bi bi-box-seam"></i> Stock Details
    </a>
</li>
```

2. Or directly visit: `http://localhost:8000/index.php?page=stock_details`

**What you'll see:**
- Table showing all items with stock breakdown
- Columns: Total Stock | On Hold (yellow) | Frozen (blue) | Available (green)
- "View Details" button for items with reservations
- Detailed reservation list showing:
  - Quotation number
  - Customer name
  - Quantity reserved
  - Reservation status (HOLD/FREEZE)

### **Method 2: Database Query**

Run this SQL to see all active reservations:

```sql
SELECT 
    sr.id,
    sr.reservation_status,
    sr.quantity,
    i.code as item_code,
    i.name as item_name,
    q.quote_no,
    c.name as customer_name,
    q.status as quote_status,
    sr.created_at
FROM stock_reservations sr
JOIN quotation_lines ql ON sr.quotation_line_id = ql.id
JOIN quotations q ON ql.header_id = q.id
JOIN items i ON sr.item_id = i.id
JOIN customers c ON q.customer_id = c.id
WHERE sr.reservation_status IN ('HOLD', 'FREEZE')
ORDER BY sr.created_at DESC;
```

### **Method 3: Test Script**

**File:** `test_stock_reservations.php`

**Run:**
```bash
php test_stock_reservations.php
```

**Output shows:**
- Stock breakdown for all items
- Active reservation details
- Validation test results
- System statistics

---

## How It Works - Step by Step

### **Scenario 1: Creating a Quotation**

1. **User fills quotation form**
   - Selects items and quantities
   - Clicks "Save Quotation"

2. **Client-side validation** (`quotation_form.php` line 545-590)
   ```javascript
   function validateForm() {
       // Check if quantity > available stock
       if (qty > availableStock) {
           alert('Insufficient stock...');
           return false; // Prevents submission
       }
   }
   ```

3. **Server-side validation** (`QuotationModel.php`)
   ```php
   $stockErrors = $reservationModel->validateStockAvailability($lines);
   if (!empty($stockErrors)) {
       throw new Exception("Insufficient stock for: ...");
   }
   ```

4. **Create quotation** (if validation passes)
   - Insert into `quotations` table
   - Insert into `quotation_lines` table

5. **Reserve stock** (automatic)
   ```php
   $reservationModel->reserveStock($lineId, $itemId, $quantity);
   // Creates record with status = 'HOLD'
   ```

6. **Result:**
   - Quotation saved
   - Stock reserved (yellow in Stock Details)
   - Available stock reduced

### **Scenario 2: Quotation Status → WON**

1. **User clicks status dropdown**
   - Selects "Mark as WON"
   - Confirms

2. **Server processes** (`QuotationModel.php` updateStatus)
   ```php
   if ($status === 'WON') {
       $reservationModel->freezeReservationsByQuote($id);
   }
   ```

3. **Database update:**
   ```sql
   UPDATE stock_reservations
   SET reservation_status = 'FREEZE'
   WHERE quotation_line_id IN (...)
   AND reservation_status = 'HOLD'
   ```

4. **Result:**
   - Quotation status = WON
   - Reservation status = FREEZE (blue in Stock Details)
   - Stock frozen for shipping
   - Quotation becomes locked (cannot edit)

### **Scenario 3: Quotation Status → LOST**

1. **User marks quotation as LOST**

2. **Server processes:**
   ```php
   if ($status === 'LOST') {
       $reservationModel->releaseReservationsByQuote($id);
   }
   ```

3. **Database update:**
   ```sql
   UPDATE stock_reservations
   SET reservation_status = 'RELEASED'
   WHERE quotation_line_id IN (...)
   ```

4. **Result:**
   - Quotation status = LOST
   - Reservation status = RELEASED
   - Stock returned to available
   - Other quotations can now use this stock

---

## Testing the System

### **Test 1: View Current Reservations**

```bash
# Run test script
php test_stock_reservations.php
```

### **Test 2: Create Quotation with Stock Check**

1. Go to: `http://localhost:8000/index.php?page=quotation_form`
2. Select a customer
3. Add an item
4. **Watch the stock availability** display below quantity field
5. Try entering quantity > available
6. **See red warning:** "Insufficient stock! Available: XX"
7. Try to save → **Alert prevents submission**

### **Test 3: View Stock Details Page**

1. Go to: `http://localhost:8000/index.php?page=stock_details`
2. See table with color-coded columns:
   - 🟡 Yellow = On Hold
   - 🔵 Blue = Frozen
   - 🟢 Green = Available
3. Click "View Details" for items with reservations
4. See which quotations are holding/freezing stock

### **Test 4: Status Transitions**

1. Create a quotation (status = SHARED)
2. Check Stock Details → see HOLD reservation (yellow)
3. Change status to FINAL → still HOLD
4. Change status to WON → becomes FREEZE (blue)
5. Check Stock Details → see FREEZE reservation
6. Try creating another quotation → available stock is reduced

### **Test 5: Release Stock**

1. Create a quotation
2. Check available stock (reduced)
3. Change quotation status to LOST
4. Check available stock (increased back)
5. Verify you can now create quotation with that stock

---

## Quick Reference - File Locations

| Component | File Path |
|-----------|-----------|
| Reservation Logic | `src/InventoryReservationModel.php` |
| Quotation Integration | `src/QuotationModel.php` |
| Stock Details UI | `templates/stock_details.php` |
| Quotation Form UI | `templates/quotation_form.php` |
| Database Schema | `sql/stock_reservations.sql` |
| Test Script | `test_stock_reservations.php` |
| Migration Script | `migrate_reservations.php` |

---

## Color Coding

- 🟡 **HOLD (Yellow)** - Stock reserved for quotation (SHARED/FINAL status)
- 🔵 **FREEZE (Blue)** - Stock frozen for shipping (WON status)
- 🟢 **Available (Green)** - Stock available for new quotations
- ⚪ **RELEASED** - Stock released back (LOST status) - not shown in active view

---

## Common Questions

**Q: Where can I see which quotations are holding stock?**
A: Go to Stock Details page and click "View Details" for any item with reservations.

**Q: How do I know if a quotation has reserved stock?**
A: Check the `stock_reservations` table or use the test script.

**Q: Can I edit a quotation that has frozen stock?**
A: No, quotations with WON or LOST status are locked.

**Q: What happens if I delete a quotation?**
A: The reservations are automatically deleted (CASCADE) and stock is released.

**Q: How do I see available stock for an item?**
A: Use `InventoryReservationModel->getAvailableStock($itemId)` or check Stock Details page.
