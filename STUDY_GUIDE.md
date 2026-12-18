# How the inventory works

## Follow one request

Open `index.php`. PHP runs on the server and sends HTML to the browser. Without a login, the browser is redirected to `login.php`. After login, the inventory page reads the products from MySQL. Clicking **Add product** opens `product.php`. Saving sends a form to PHP, which writes the product and redirects back to the list.

## Connect the code to the lectures

- **Lecture 9** explains requests, responses and PHP output. In the HTML, `<?= $title ?>` is short for `<?php echo $title; ?>`.
- **Lecture 10** covers conditions, loops and arrays. In `product.php`, a `foreach` loop builds an associative array of categories. If Food has ID 1, then `$categories[1]` holds `'Food'`. Checking `isset($categories[$category])` tells us whether the selected ID exists.
- **Lecture 11** covers functions and files. Both protected pages call `requireLogin()` from `common.php`. The upload code uses `mkdir` to create a folder and `unlink` to remove a file.

PHP fills several arrays for us. `$_GET` holds values from the URL, `$_POST` holds submitted form fields, `$_FILES` describes uploaded files and `$_SESSION` remembers values between requests. In `$_GET['id'] ?? 0`, the zero is the default when there is no ID.

### Read one database query

The assignment adds database access to the lecture examples. Here is how `product.php` loads one product.

```php
$statement = $db->prepare('SELECT * FROM products WHERE id = ?');
$statement->execute([$id]);
$product = $statement->fetch();
```

PDO is PHP's built-in database interface. The arrow calls an operation on the connection or statement. First we prepare the question, then supply the ID, then read one row. If the URL ends in `?id=4`, PHP asks for product 4. We can read its name with `$product['name']`. If no row matches, `fetch()` returns false.

## Files and tables

- **database.sql** creates three tables and inserts two users and three categories. Each table has an automatically assigned primary key called `id`.
- **common.php** starts the session, checks form tokens and login status, and opens the PDO connection. The `redirect` function sends the browser to another page and stops execution. The `escape` function uses `htmlspecialchars` so a name like `<Pen>` appears as text.
- **login.php** handles login and logout.
- **index.php** builds the search query, calculates the total and prints one table row per product.
- **product.php** handles adding, editing and confirming deletion.
- **style.css** controls form spacing, table borders and thumbnail size.
- **README.md** contains setup steps and passwords. This guide explains how to demonstrate the program.

Each product has a name, quantity, unit price, image path and category ID. One category can have many products. Each product belongs to one category. For example, if Food has ID 1, both Bread and Milk can store 1 in `products.category_id`. The foreign key requires that ID to exist in `categories.id`. The list uses a SQL `JOIN` on those columns to display Food.

The users table is separate. It stores a username, password hash and role. Products are shared by both accounts.

## Login and permissions

1. The login form sends the username and password using POST. A prepared query looks up the username. PDO passes the values separately from the SQL using `?` placeholders.
2. `password_verify` checks the password against the stored hash. On success PHP changes the session ID and saves the role in `$_SESSION`. A cookie lets PHP find the same session on later requests.
3. Both roles can view, add and edit. Only admins see **Delete**. The server also checks the role in `product.php` and returns HTTP 403 if an employee tries the delete URL directly.
4. Every POST form includes a hidden random token from the session. The server rejects missing or incorrect tokens to help prevent another site from submitting actions on the user's behalf.
5. **Log out** submits a form to `login.php`, which destroys the session.

## Product operations and images

| Operation | What happens |
| --- | --- |
| Create | Without an ID, the form starts empty. Saving runs an INSERT. |
| Read | The inventory uses SELECT to list products. The edit page uses SELECT with the product ID to load one row. |
| Update | With an ID, the form shows the existing values. UPDATE changes the row matching that ID. |
| Delete | The delete link opens a confirmation page. Cancel returns to the list. Confirm submits POST, deletes the row by ID and removes its image. |

The browser checks required fields. PHP also checks the name, whole nonnegative quantity, nonnegative price with up to two decimal places and category ID. The database uses DECIMAL for prices to keep two decimal places.

The form uses `multipart/form-data` so the browser can send a file. PHP puts the upload details in `$_FILES`. A new product requires an image. PHP checks upload errors, size, file type and image information. It chooses a random filename with a JPEG or PNG extension and calls `move_uploaded_file`. MySQL stores a path such as `uploads/abc123.png`. The browser uses that path in an image tag.

On edit, leaving the file field empty keeps the old path. With a replacement, PHP saves the new file, updates the row, then calls `unlink` to remove the old file.

## Search and total

The search form uses GET, so filters appear in the URL. SQL `LIKE` with `%pp%` finds Apple because the percent signs allow text on either side. An empty name matches all names. PHP adds conditions for a selected category, minimum price and maximum price. Each condition uses AND, so all active filters must match. Both price limits include the boundary. `ORDER BY products.name` sorts alphabetically.

A separate query calculates `SUM(quantity * price)` across all products. Filters only change the displayed rows. An empty table gives SQL NULL, which PHP displays as 0.00.

## Practice demonstration

1. Sign in as employee. Add Zebra with quantity 3 and price 5.00. Edit the price to 6.00 without choosing a file. Check that the image stays. Edit again to replace it.
2. Add Apple in a different category with quantity 3 and price 2.50. Apple appears first. The total is 18.00 + 7.50 = **25.50**.
3. Search for pp, select Apple's category and set both price limits to 2.50. Only Apple appears. The total remains 25.50. Clear the filters and show that the employee has no Delete link.
4. Log out and sign in as admin. Open Delete for Zebra and cancel. Then repeat and confirm. Only Apple remains and the total becomes **7.50**.

## Likely questions

- **Why use a category ID?** Many products can share one category name stored in a single row.
- **How does PHP distinguish add from edit?** An existing product ID in the URL selects edit mode.
- **Why check the role twice?** Hiding the link helps the user. The server check prevents unauthorized deletion.
- **Why use prepared statements?** They keep submitted values separate from SQL instructions.
- **Why use GET for search and POST for changes?** A search URL can be reopened safely. Changes require submitting a form.
- **Why redirect after saving?** Refreshing the list then repeats a read instead of submitting the product again.
- **What if two images have the same original name?** PHP generates a new random filename for each upload.
- **Why does filtering leave the total unchanged?** The total query has no search conditions.

## Likely live edits the professor might ask for

Practice with Apple and Zebra before step 4 of the demonstration. Take turns making one change and explaining why it works. Undo each practice edit before the next one so the submitted project still follows the assignment.

### “Show the most expensive product first.”

In `index.php`, find `ORDER BY products.name` and replace it with `ORDER BY products.price DESC`. Leave the category dropdown's query alone. `DESC` means descending order. Zebra at 6.00 should appear above Apple at 2.50.

### “Make search match only the beginning of the name.”

In `index.php`, change `$params = ["%$name%"];` to `$params = ["$name%"];`. The remaining percent sign allows extra letters after the search text. Search for `Ap` and then `pp`. Only the first search should find Apple.

### “Show the total value of each product in the table.”

In `index.php`, put `<th>Value</th>` between the Price and Actions headings. Inside the product loop, add this cell immediately after the price cell.

```php
<td><?= number_format($product['quantity'] * $product['price'], 2) ?></td>
```

Apple should show 7.50 and Zebra should show 18.00. The heading appears once. The cell repeats for every product because it is inside the loop.

### “Highlight quantities below five in red.”

In `index.php`, replace the quantity cell with this line.

```php
<td class="<?= $product['quantity'] < 5 ? 'low' : '' ?>"><?= $product['quantity'] ?></td>
```

In `style.css`, add `.low { color: red; font-weight: bold; }`. PHP chooses the class and CSS controls its appearance. Test quantities 4 and 5. Only 4 should be red.

### “Show how many different products we have.”

In the total query in `index.php`, replace `SUM(quantity * price)` with `COUNT(*)`. Change the label to **Number of products** and replace `number_format($total ?? 0, 2)` with `$total`. Expect 2 because each product has one row. If the professor asks for the number of individual units instead, use `SUM(quantity)` and display `$total ?? 0`. Expect 6.

### “Limit each image to 1 MB.”

In `product.php`, change the file size limit from `2097152` to `1048576` bytes. Change both occurrences of **2 MB** to **1 MB** so the form label and error message agree. Try a 1.5 MB image. PHP should reject it even though its format is allowed.

### “Add a Books category.”

Run this once in the SQL tab of the `inventory` database in phpMyAdmin.

```sql
INSERT INTO categories (name) VALUES ('Books');
```

Reload the inventory and Add product pages. Both dropdowns should show Books because both read the categories table. Editing `database.sql` alone only affects future imports. For practice, use a disposable database.

### “Allow only admins to add products, but keep editing available to employees.”

Use the existing Delete permission as a guide. In `index.php`, wrap the Add product link in the same role check used for Delete.

```php
<?php if ($_SESSION['role'] === 'admin') { ?>
    <a class="button add" href="product.php">Add product</a>
<?php } ?>
```

In `product.php`, add this check just after the line that sets `$id`, before any form processing.

```php
if ($id === 0 && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Only admins can add products.');
}
```

A new product has no ID yet, so the page uses zero. As employee, type `product.php` directly into the address bar. Access should be denied, while Edit on an existing row should still work. As admin, check that Add product still opens.
