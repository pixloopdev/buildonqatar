-- Buildon Accounts Database Schema

-- Clients table
CREATE TABLE clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    contact TEXT,
    email TEXT,
    phone TEXT,
    address TEXT,
    total_invoice REAL DEFAULT 0,
    total_paid REAL DEFAULT 0,
    balance REAL DEFAULT 0
);

-- Vendors table
CREATE TABLE vendors (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    contact TEXT,
    email TEXT,
    phone TEXT,
    address TEXT,
    total_business REAL DEFAULT 0,
    total_paid REAL DEFAULT 0,
    balance REAL DEFAULT 0
);

-- Projects table
CREATE TABLE projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    client_id INTEGER,
    total_income REAL DEFAULT 0,
    total_expenses REAL DEFAULT 0,
    profit REAL DEFAULT 0,
    FOREIGN KEY(client_id) REFERENCES clients(id)
);

-- Quotations table
CREATE TABLE quotations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER,
    project_id INTEGER,
    date TEXT,
    status TEXT DEFAULT 'pending',
    total_amount REAL,
    FOREIGN KEY(client_id) REFERENCES clients(id),
    FOREIGN KEY(project_id) REFERENCES projects(id)
);

-- Quotation Items table
CREATE TABLE quotation_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    quotation_id INTEGER,
    description TEXT,
    quantity REAL,
    price REAL,
    total REAL,
    FOREIGN KEY(quotation_id) REFERENCES quotations(id)
);

-- Invoices table
CREATE TABLE invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    quotation_id INTEGER,
    client_id INTEGER,
    date TEXT,
    status TEXT DEFAULT 'unpaid',
    total_amount REAL,
    paid_amount REAL DEFAULT 0,
    balance REAL,
    FOREIGN KEY(quotation_id) REFERENCES quotations(id),
    FOREIGN KEY(client_id) REFERENCES clients(id)
);

-- Payments table
CREATE TABLE payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    invoice_id INTEGER,
    amount REAL,
    date TEXT,
    payment_method TEXT,
    FOREIGN KEY(invoice_id) REFERENCES invoices(id)
);

-- Employees table
CREATE TABLE employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    monthly_salary REAL,
    per_day_rate REAL,
    per_hour_rate REAL,
    advances REAL DEFAULT 0,
    deductions REAL DEFAULT 0
);

-- Attendance table
CREATE TABLE attendance (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    employee_id INTEGER,
    month INTEGER,
    year INTEGER,
    working_days REAL,
    overtime_hours REAL,
    total_earnings REAL,
    FOREIGN KEY(employee_id) REFERENCES employees(id)
);

-- Outside Labours table
CREATE TABLE outside_labours (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    trade TEXT,
    daily_rate REAL
);

-- Vehicles table
CREATE TABLE vehicles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    type TEXT,
    registration TEXT
);

-- Transactions table (General Ledger)
CREATE TABLE transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date TEXT,
    description TEXT,
    amount REAL,
    type TEXT, -- 'income' or 'expense'
    source TEXT, -- e.g., 'client_payment', 'vendor_payment', 'project_expense'
    payment_method TEXT
);

-- Account Balances table
CREATE TABLE account_balances (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    account_type TEXT, -- 'bank', 'savings', 'credit'
    balance REAL DEFAULT 0
);

-- Expenses table (for projects)
CREATE TABLE expenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER,
    description TEXT,
    amount REAL,
    date TEXT,
    payment_method TEXT,
    FOREIGN KEY(project_id) REFERENCES projects(id)
);

-- Vendor Payments table
CREATE TABLE vendor_payments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    vendor_id INTEGER,
    amount REAL,
    date TEXT,
    payment_method TEXT,
    FOREIGN KEY(vendor_id) REFERENCES vendors(id)
);