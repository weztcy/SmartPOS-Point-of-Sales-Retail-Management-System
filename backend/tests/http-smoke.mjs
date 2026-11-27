// Read-only integration smoke test through the same origin used by the frontend.
const base = process.env.SMARTPOS_URL || 'http://127.0.0.1:5173';
async function request(path, token, body) {
  const response=await fetch(base+'/api'+path,{method:body?'POST':'GET',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json'}:{}),...(token?{Authorization:'Bearer '+token}:{})},...(body?{body:JSON.stringify(body)}:{})});
  return {status:response.status,data:await response.json()};
}
const check=(condition,message)=>{if(!condition)throw new Error(message)};
const credentials={email:process.env.DEMO_EMAIL||'owner@smartpos.test',password:process.env.DEMO_PASSWORD||'SmartPOS123!'};
let ownerToken, cashierToken;
try {
  const login=await request('/auth/login',null,credentials);check(login.status===200,'Owner login failed');ownerToken=login.data.token;
  const routes=['/products?branch_id=all','/categories','/branches','/suppliers','/customers','/users','/sales?branch_id=all','/inventory/stocks?branch_id=all','/inventory/movements?branch_id=all','/purchase-receipts?branch_id=all','/inventory/transfers?branch_id=all','/reports/cashiers?branch_id=all','/audit-logs?branch_id=all','/settings'];
  for(const route of routes){const result=await request(route,ownerToken);check(result.status===200,route+' returned '+result.status);console.log('PASS '+route)}
  const recon=await request('/inventory/reconciliation?branch_id=all',ownerToken);check(recon.status===200&&recon.data.ok,'Reconciliation mismatch: '+JSON.stringify(recon.data));console.log('Reconciliation: '+JSON.stringify(recon.data));
  const report=await request('/reports/sales?branch_id=all',ownerToken);check(report.status===200,'Report failed');check(report.data.daily.reduce((n,d)=>n+d.net,0)===report.data.totals.net,'Daily report does not reconcile');check(report.data.branches.reduce((n,d)=>n+d.net,0)===report.data.totals.net,'Branch report does not reconcile');
  if (process.env.SMARTPOS_CHECK_OPERATIONS === '1') await checkOperations(ownerToken);
  const cashier=await request('/auth/login',null,{email:'cashier@smartpos.test',password:'SmartPOS123!'});check(cashier.status===200,'Cashier login returned '+cashier.status);cashierToken=cashier.data.token;
  const forbidden=await request('/products?branch_id=2',cashierToken);check(forbidden.status===403,'Branch isolation failed');
  const products=await request('/products?branch_id=1&search=8990000000002',cashierToken);check(products.status===200&&products.data.data.length===1&&!('cost' in products.data.data[0]),'Barcode/cost isolation failed');
  console.log('PASS report reconciliation, branch isolation, barcode and cost visibility.');
} finally {
  if(ownerToken)await request('/auth/logout',ownerToken,{});
  if(cashierToken)await request('/auth/logout',cashierToken,{});
}

async function checkOperations(token) {
  const read = async (path, params = {}) => {
    const search = new URLSearchParams(params);
    const result = await request(path + (search.size ? '?' + search : ''), token);
    check(result.status === 200, `${path} returned ${result.status}`);
    return result.data;
  };
  const sum = (rows, key) => rows.reduce((total, row) => total + Number(row[key]), 0);
  const pageTwo = async (path, params, minimum) => {
    const first = await read(path, params);
    const second = await read(path, { ...params, page: 2 });
    check(first.total >= minimum && first.last_page > 1, `${path} lacks scale`);
    const firstIds = new Set(first.data.map(row => row.id));
    check(second.data.length && second.data.every(row => !firstIds.has(row.id)), `${path} pagination overlaps`);
    return first.data;
  };

  const allBranches = await read('/branches');
  const branch = allBranches.data.find(row => row.code === 'JKS');
  check(allBranches.total >= 7 && branch, 'New branches missing');
  const branchId = branch.id;
  const catalog = await read('/products', { branch_id: branchId, search: 'NM-DRK-', per_page: 25 });
  const product = catalog.data.find(row => row.name === 'Le Minerale Air Mineral 600ml');
  check(product && catalog.total >= 8, 'SKU search missing assortment');
  const barcode = await read('/products', { branch_id: branchId, search: product.barcodes[0] });
  check(barcode.total === 1 && barcode.data[0].id === product.id, 'Barcode must resolve one product');
  const categories = await read('/categories');
  check(categories.total >= 15, 'Category scale missing');
  await pageTwo('/products', { per_page: 25, active: true }, 180);
  await pageTwo('/suppliers', { per_page: 25, active: true }, 35);
  await pageTwo('/users', { per_page: 25 }, 35);
  await pageTwo('/customers', { per_page: 200, active: true }, 350);
  const inactive = await read('/customers', { active: false });
  check(inactive.total >= 10 && inactive.data.every(row => !row.active), 'Inactive customer filter failed');
  const customer = (await read('/customers', { search: 'Kedai Dua Meja' })).data[0];
  const history = await read(`/customers/${customer.id}/history`);
  check(history.total > 0 && history.data.every(row => row.customer_id === customer.id), 'Customer history is empty or does not match');
  const carts = await read('/held-carts', { branch_id: branchId });
  check(carts.length && carts.every(cart => cart.branch_id === branchId && cart.cart.items.length > 1), 'Held carts lack valid branch items');

  const saleRows = await pageTwo('/sales', { branch_id: branchId }, 200);
  check(saleRows.every(row => row.branch_id === branchId), 'Sale branch filter failed');
  const found = await read('/sales', { branch_id: branchId, search: saleRows[0].number });
  check(found.total === 1 && found.data[0].id === saleRows[0].id, 'Sale search is not exact for a full number');
  for (const status of ['paid', 'partial_return', 'returned', 'void']) {
    const sales = await read('/sales', { status });
    check(sales.total > 0 && sales.data.every(row => row.status === status), `Sale status ${status} missing`);
    const detail = await read(`/sales/${sales.data[0].id}`);
    check(detail.total === sum(detail.items, 'total') && detail.total === sum(detail.payments, 'amount'), 'Sale detail totals mismatch');
    if (status !== 'paid') check(detail.returns.length > 0, 'Sale is missing associated refund');
  }

  const low = await read('/inventory/stocks', { branch_id: branchId, low: true });
  check(low.total > 0 && low.data.every(row => row.branch_id === branchId && row.quantity <= row.min_stock), 'Low-stock filter failed');
  await pageTwo('/inventory/stocks', { branch_id: 'all' }, 1200);
  await pageTwo('/inventory/movements', { branch_id: branchId }, 500);
  for (const type of ['purchase', 'adjustment', 'stocktake', 'transfer_out', 'transfer_in', 'return', 'void']) {
    const movements = await read('/inventory/movements', { type });
    check(movements.total && movements.data.every(row => row.type === type && row.before_qty + row.quantity === row.after_qty), `Missing or invalid movement ${type}`);
  }
  const receipts = await pageTwo('/purchase-receipts', {}, 150);
  for (const status of ['draft', 'posted']) {
    const receipt = receipts.find(row => row.status === status);
    check(receipt, `Missing purchase receipt with status ${status}`);
    const detail = await read(`/purchase-receipts/${receipt.id}`);
    check(detail.items.length > 1 && detail.items.reduce((total, row) => total + row.quantity * row.cost, 0) === detail.total, 'Purchase receipt total mismatch');
  }
  const transfers = await pageTwo('/inventory/transfers', {}, 51);
  for (const status of ['shipped', 'received']) {
    check(transfers.some(row => row.status === status && row.from_branch_id !== row.to_branch_id), `Transfer status ${status} missing`);
  }
  await pageTwo('/audit-logs', {}, 3000);
  const audit = await read('/audit-logs', { branch_id: branchId, action: 'stock.stocktake', entity: 'products' });
  check(audit.data.length && audit.data.every(row => row.branch_id === branchId && row.action === 'stock.stocktake' && row.before_data && row.after_data), 'Audit does not show before/after branch activity');
  const settings = await read('/settings');
  check(settings.name && settings.receipt_footer && settings.currency === 'IDR', 'Store settings missing');

  const dateOf = (createdAt) => new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit',
  }).format(new Date(createdAt.replace(' ', 'T') + 'Z'));
  const to = dateOf(saleRows[0].created_at);
  const start = new Date(to + 'T12:00:00Z');
  start.setUTCDate(start.getUTCDate() - 29);
  const from = start.toISOString().slice(0, 10);
  const period = { from, to };
  const report = await read('/reports/sales', period);
  check(report.totals.transactions >= 500 && report.daily.length === 30 && report.branches.length >= 7, 'Sales report has insufficient branch or date coverage');
  check(report.daily.every(row => row.transactions > 0), 'Sales chart has a day without transactions');
  for (const key of ['net', 'tax', 'cost', 'profit', 'quantity']) {
    check(['daily', 'products', 'branches', 'cashiers'].every(group => sum(report[group], key) === report.totals[key]), `Report totals do not reconcile for ${key}`);
  }
  const scoped = await read('/reports/sales', { ...period, branch_id: branchId, category_id: product.category_id, product_id: product.id });
  check(scoped.totals.transactions > 0 && scoped.products.length === 1 && scoped.products[0].id === product.id && scoped.branches.length === 1 && scoped.branches[0].id === branchId, 'Product/category/branch report filter failed');
  const byCashier = await read('/reports/sales', { ...period, user_id: scoped.cashiers[0].id });
  check(byCashier.cashiers.length === 1 && byCashier.cashiers[0].id === scoped.cashiers[0].id, 'Cashier report filter failed');
  const csv = await fetch(base + '/api/reports/sales/export?' + new URLSearchParams(period), {
    headers: { Authorization: 'Bearer ' + token, Accept: 'text/csv' },
  });
  check(csv.ok && csv.headers.get('content-type').includes('text/csv'), 'Sales CSV export failed');
  const rows = (await csv.text()).trim().split(/\r?\n/).slice(1).map(line => line.split(';'));
  check(rows.length === report.daily.length && rows.every((row, index) => row[0] === report.daily[index].id && Number(row[1]) === report.daily[index].net), 'Sales CSV does not match daily report');
  console.log('PASS expanded retail dataset: pagination, barcode, branch and date filters, refunds, inventory states and audit, 30-day report and CSV.');
}
