# 💳 Payment Flow Diagram - Task 13

## Complete Payment Integration Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         PAYMENT FLOW OVERVIEW                           │
└─────────────────────────────────────────────────────────────────────────┘

USER JOURNEY:
1. Browse Products → 2. Add to Cart → 3. View Cart → 4. Checkout → 
5. Payment → 6. Success/Failure


┌─────────────────────────────────────────────────────────────────────────┐
│                      DETAILED FLOW WITH FILES                           │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────┐
│  1. BROWSE   │  views/home.php, views/all_products.php
│   PRODUCTS   │  • Display product grid
└──────┬───────┘  • Category/Brand filtering
       │          • Product search
       ↓
┌──────────────┐
│   2. ADD TO  │  actions/add_to_cart_action.php
│     CART     │  • Check if product already in cart
└──────┬───────┘  • Add with quantity
       │          • Tied to IP address (guest support)
       ↓
┌──────────────┐
│  3. VIEW     │  views/cart.php
│     CART     │  • Display cart items with images
└──────┬───────┘  • Update quantities
       │          • Remove items
       │          • Show total price
       ↓
       │  ⚠️ MUST BE LOGGED IN ⚠️
       ↓
┌──────────────┐
│  4. CHECKOUT │  views/checkout.php
│    REVIEW    │  • Review order summary
└──────┬───────┘  • Display customer info
       │          • Show delivery details
       │          • Confirm total amount
       ↓
┌──────────────┐
│  5. PAYMENT  │  views/payment.php
│   INTERFACE  │  • Display cart summary
└──────┬───────┘  • Initialize Paystack Inline JS
       │          • Customer clicks "Pay Now"
       ↓
┌──────────────────────────────────────────────────────────┐
│             PAYSTACK INLINE MODAL OPENS                  │
│  ┌────────────────────────────────────────────────────┐  │
│  │  🔒 Secure Payment Gateway                        │  │
│  │  • Customer enters card details                   │  │
│  │  • Paystack processes payment                     │  │
│  │  • Returns success/failure                        │  │
│  └────────────────────────────────────────────────────┘  │
└───────────────┬──────────────────────────────────────────┘
                │
       ┌────────┴────────┐
       │                 │
    SUCCESS          CANCELLED
       │                 │
       ↓                 ↓
┌──────────────┐  ┌──────────────┐
│6a. PROCESS   │  │6b. CANCELLED │
│   PAYMENT    │  │   BY USER    │
└──────┬───────┘  └──────┬───────┘
       │                 │
       ↓                 └──→ Stay on payment.php
┌─────────────────────────────────────────────────┐
│  actions/process_payment_action.php             │
│  ┌───────────────────────────────────────────┐  │
│  │ STEP 1: SERVER-SIDE VERIFICATION          │  │
│  │ ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━ │  │
│  │ • Get payment reference from callback     │  │
│  │ • Call Paystack API with SECRET KEY       │  │
│  │ • Verify transaction status === 'success' │  │
│  │ • Verify amount matches cart total        │  │
│  │ • If ANY check fails → payment_failed.php │  │
│  └───────────────────────────────────────────┘  │
│                                                  │
│  ┌───────────────────────────────────────────┐  │
│  │ STEP 2: RECORD ORDER (Transaction)       │  │
│  │ ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━ │  │
│  │ BEGIN TRANSACTION                         │  │
│  │   1. Generate invoice number              │  │
│  │   2. INSERT into orders table             │  │
│  │   3. INSERT cart items into orderdetails  │  │
│  │   4. DELETE cart items                    │  │
│  │ COMMIT (or ROLLBACK on error)             │  │
│  └───────────────────────────────────────────┘  │
└────────────┬────────────────────────────────────┘
             │
    ┌────────┴────────┐
    │                 │
 SUCCESS          FAILURE
    │                 │
    ↓                 ↓
┌──────────────┐  ┌──────────────┐
│7a. SUCCESS   │  │7b. FAILURE   │
│    PAGE      │  │    PAGE      │
└──────┬───────┘  └──────┬───────┘
       │                 │
       ↓                 ↓
views/payment_success.php  views/payment_failed.php
• Display invoice          • Show error message
• Order details           • Preserve cart items
• Print option            • Retry options
• Email confirmation      • Support contact


┌─────────────────────────────────────────────────────────────────────────┐
│                          DATABASE OPERATIONS                            │
└─────────────────────────────────────────────────────────────────────────┘

┌─────────────┐       ┌──────────────┐       ┌────────────────┐
│   BEFORE    │       │    DURING    │       │     AFTER      │
│   PAYMENT   │       │   PAYMENT    │       │    PAYMENT     │
└─────────────┘       └──────────────┘       └────────────────┘

cart table:          Paystack API:          orders table:
┌────────────┐       ┌────────────┐         ┌────────────────┐
│ p_id       │       │ Verify     │         │ order_id       │
│ ip_add     │  →→→  │ Reference  │  →→→    │ customer_id    │
│ qty        │       │ Amount     │         │ invoice_no     │
│ c_id       │       │ Status     │         │ amount         │
└────────────┘       └────────────┘         │ payment_ref    │
                                            └────────────────┘
                                            
                                            orderdetails:
                                            ┌────────────────┐
                                            │ order_id (FK)  │
                                            │ product_id(FK) │
                                            │ qty            │
                                            │ price          │
                                            └────────────────┘


┌─────────────────────────────────────────────────────────────────────────┐
│                         MVC ARCHITECTURE FLOW                           │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────┐
│     VIEW     │  views/payment.php
│  (Frontend)  │  • HTML + Paystack JS
└──────┬───────┘  • User clicks "Pay"
       │          • Paystack modal opens
       ↓
┌──────────────┐
│   ACTION     │  actions/process_payment_action.php
│ (Entry Point)│  • Receives payment reference
└──────┬───────┘  • Validates & sanitizes input
       │          • No HTML output
       ↓
┌──────────────┐
│  CONTROLLER  │  controllers/CartController.php
│  (Director)  │  • processPayment()
└──────┬───────┘  • getOrderById()
       │          • No SQL here
       ↓
┌──────────────┐
│    MODEL     │  classes/CartClass.php
│ (Database)   │  • All SQL lives here
└──────┬───────┘  • Prepared statements
       │          • Returns data arrays
       ↓
┌──────────────┐
│   DATABASE   │  MySQL
│   (Storage)  │  • orders table
└──────────────┘  • orderdetails table


┌─────────────────────────────────────────────────────────────────────────┐
│                         SECURITY LAYERS                                 │
└─────────────────────────────────────────────────────────────────────────┘

Layer 1: LOGIN REQUIREMENT
┌────────────────────────────────────────┐
│ require_login() on checkout & payment  │
│ • Redirects guests to login page       │
│ • Saves attempted URL                  │
└────────────────────────────────────────┘
                 ↓
Layer 2: CSRF PROTECTION
┌────────────────────────────────────────┐
│ csrf_token() & csrf_verify()           │
│ • Token in all forms                   │
│ • Server validates on submit           │
└────────────────────────────────────────┘
                 ↓
Layer 3: SERVER-SIDE API VERIFICATION
┌────────────────────────────────────────┐
│ Paystack API Call with SECRET KEY      │
│ • NEVER trust client callback          │
│ • Verify status === 'success'          │
│ • Verify amount matches                │
└────────────────────────────────────────┘
                 ↓
Layer 4: AMOUNT VERIFICATION
┌────────────────────────────────────────┐
│ Compare paid vs expected               │
│ • Paid amount from Paystack API        │
│ • Expected from cart total             │
│ • Reject if mismatch > 0.01            │
└────────────────────────────────────────┘
                 ↓
Layer 5: DATABASE TRANSACTION
┌────────────────────────────────────────┐
│ BEGIN → Try → Commit/Rollback          │
│ • Atomic order recording               │
│ • Rollback on any error                │
│ • No partial orders                    │
└────────────────────────────────────────┘
                 ↓
Layer 6: ERROR LOGGING
┌────────────────────────────────────────┐
│ log_error() for all operations         │
│ • Timestamp, IP, context               │
│ • Stored in error/error.log            │
└────────────────────────────────────────┘


┌─────────────────────────────────────────────────────────────────────────┐
│                    API COMMUNICATION FLOW                               │
└─────────────────────────────────────────────────────────────────────────┘

JavaScript (payment.php)                    PHP (process_payment_action.php)
━━━━━━━━━━━━━━━━━━━━━━━━                   ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

PaystackPop.setup({
  key: 'pk_test_...',                      $url = 'https://api.paystack.co/
  amount: 100000, // GHS 1000 × 100               transaction/verify/' . $ref;
  email: 'user@example.com',               
  callback: function(response) {           $ch = curl_init();
    window.location =                      curl_setopt($ch, CURLOPT_URL, $url);
      'process_payment_action.php?         curl_setopt($ch, CURLOPT_HTTPHEADER, [
       reference=' + response.reference;     'Authorization: Bearer sk_test_...'
  }                                        ]);
});                                        
                                           $response = curl_exec($ch);
       ↓                                   $result = json_decode($response);
       
reference=PAY-1234567890                   if ($result['status'] === true &&
                                              $result['data']['status'] === 'success') {
       ↓                                      // PAYMENT VERIFIED ✓
                                              // Record order
GET /actions/process_payment_action.php      // Clear cart
    ?reference=PAY-1234567890                // Redirect to success
                                           }


┌─────────────────────────────────────────────────────────────────────────┐
│                         ERROR HANDLING PATHS                            │
└─────────────────────────────────────────────────────────────────────────┘

┌───────────────────────────────────────────┐
│         POSSIBLE FAILURE POINTS           │
└───────────────────────────────────────────┘

1. Cart Empty
   └→ Redirect to cart.php with error

2. Not Logged In
   └→ Redirect to login.php

3. Amount Mismatch (POST vs Cart)
   └→ Redirect to checkout.php

4. Payment Cancelled by User
   └→ Stay on payment.php (alert shown)

5. Paystack API Request Failed (HTTP != 200)
   └→ Redirect to payment_failed.php

6. Transaction Status != 'success'
   └→ Redirect to payment_failed.php

7. Paid Amount != Expected Amount
   └→ Redirect to payment_failed.php

8. Database Error During Order Recording
   └→ Transaction ROLLBACK
   └→ Redirect to payment_failed.php

All errors are logged to error/error.log


┌─────────────────────────────────────────────────────────────────────────┐
│                      TESTING WORKFLOW                                   │
└─────────────────────────────────────────────────────────────────────────┘

1. SETUP
   ├─ Import database/create_orders_tables.sql
   ├─ Configure Paystack keys
   └─ Run test_payment_setup.php

2. TEST SUCCESS FLOW
   ├─ Add products to cart
   ├─ Proceed to checkout (login if needed)
   ├─ Click "Proceed to Payment"
   ├─ Click "Pay GHS X.XX Now"
   ├─ Enter test card: 4084 0840 8408 4081
   ├─ Verify redirect to payment_success.php
   └─ Check database for order record

3. TEST CANCELLATION
   ├─ Go to payment page
   ├─ Click "Pay Now"
   ├─ Close Paystack modal
   └─ Verify cart preserved

4. TEST FAILURE
   ├─ Use invalid secret key
   ├─ Verify redirect to payment_failed.php
   └─ Check error.log for details


┌─────────────────────────────────────────────────────────────────────────┐
│                     FILE DEPENDENCY GRAPH                               │
└─────────────────────────────────────────────────────────────────────────┘

views/checkout.php
    │
    ├─→ core/core.php (session, helpers)
    ├─→ controllers/CartController.php
    ├─→ controllers/CustomerController.php
    └─→ views/layout/header.php & footer.php
              ↓
views/payment.php
    │
    ├─→ core/core.php
    ├─→ controllers/CartController.php
    └─→ Paystack Inline JS (CDN)
              ↓
actions/process_payment_action.php
    │
    ├─→ core/core.php
    ├─→ controllers/CartController.php
    ├─→ Paystack API (cURL)
    └─→ classes/CartClass.php
              │
              └─→ core/db_class.php
                      │
                      └─→ core/db_cred.php
              ↓
views/payment_success.php
    │
    ├─→ core/core.php
    ├─→ controllers/CartController.php
    └─→ classes/CartClass.php → getOrderById()


┌─────────────────────────────────────────────────────────────────────────┐
│                     QUICK REFERENCE SUMMARY                             │
└─────────────────────────────────────────────────────────────────────────┘

KEY FILES:
• checkout.php         → Order review page
• payment.php          → Paystack payment interface
• process_payment_action.php → Server verification & recording
• payment_success.php  → Invoice display
• CartClass.php        → Payment database logic

KEY METHODS:
• processPayment()     → Records order in transaction
• getOrderById()       → Fetches order with items
• require_login()      → Blocks guests
• csrf_verify()        → Validates CSRF token

PAYSTACK:
• Public Key  → views/payment.php (client-side)
• Secret Key  → actions/process_payment_action.php (server-side)
• Test Card   → 4084 0840 8408 4081, CVV: 408

DATABASE:
• orders table         → Order header
• orderdetails table   → Order line items
• Foreign Keys         → customer_id, product_id, order_id
```

---

## 🎯 Key Takeaways

1. **NEVER trust client-side payment callbacks** - Always verify server-side
2. **Use database transactions** - Ensure atomic operations
3. **Verify amounts match** - Prevent tampering
4. **Log everything** - Essential for debugging payment issues
5. **Follow MVC strictly** - Keeps code maintainable

---

**This diagram is your complete reference for understanding the Task 13 payment integration!** 🚀
