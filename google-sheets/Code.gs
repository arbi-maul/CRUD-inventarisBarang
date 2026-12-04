const HEADERS = ['ID', 'Kode Barang', 'Nama Barang', 'Jumlah', 'Kondisi'];
const TAB_ID = 0;
const SETUP_TOKEN = '';
const INITIAL_ITEMS = [
  ['BR001', 'Laptop', 10, 'Baik'],
  ['BR002', 'Proyektor', 5, 'Baik'],
  ['BR003', 'Printer', 3, 'Rusak'],
  ['BR004', 'Meja Komputer', 12, 'Baik'],
  ['BR005', 'Kursi Kantor', 18, 'Baik'],
  ['BR006', 'Monitor', 8, 'Baik'],
  ['BR007', 'Keyboard', 16, 'Baik'],
  ['BR008', 'Mouse', 16, 'Baik'],
  ['BR009', 'Router', 4, 'Baik'],
  ['BR010', 'Switch Jaringan', 2, 'Rusak'],
  ['BR011', 'Kabel HDMI', 9, 'Baik'],
  ['BR012', 'Stopkontak', 7, 'Baik'],
  ['BR013', 'Webcam', 6, 'Baik'],
  ['BR014', 'Headset', 10, 'Baik'],
  ['BR015', 'Speaker', 2, 'Rusak'],
  ['BR016', 'Scanner', 2, 'Baik'],
  ['BR017', 'Papan Tulis', 3, 'Baik'],
  ['BR018', 'Lemari Arsip', 4, 'Baik'],
  ['BR019', 'UPS', 3, 'Rusak'],
  ['BR020', 'Adaptor USB', 11, 'Baik'],
];

// Jalankan sekali dari editor Apps Script yang dibuka melalui spreadsheet.
function siapkanKoneksi() {
  const spreadsheet = SpreadsheetApp.getActiveSpreadsheet();
  if (!spreadsheet) throw new Error('Buka Apps Script melalui menu Ekstensi pada spreadsheet target.');
  const lock = LockService.getScriptLock();
  lock.waitLock(10000);
  try {
    const properties = PropertiesService.getScriptProperties();
    if (!properties.getProperty('INITIALIZED')) {
      const sheet = getInventoryTab(spreadsheet);
      const rows = inventoryRows(sheet);
      const existingCodes = new Set(rows.map(row => row.code.toUpperCase()));
      let lastId = rows.reduce((max, row) => Math.max(max, row.id), 0);
      const missing = INITIAL_ITEMS.filter(([code]) => !existingCodes.has(code)).map(item => [++lastId, ...item]);
      if (missing.length > 0) {
        const lastRow = rows.reduce((max, row) => Math.max(max, row.row), 1);
        sheet.insertRowsAfter(lastRow, missing.length);
        sheet.getRange(lastRow + 1, 1, missing.length, HEADERS.length).setValues(missing);
      }
      SpreadsheetApp.flush();
      properties.setProperties({INITIALIZED: '1', LAST_ITEM_ID: String(lastId)});
    }
    registerConnection(spreadsheet);
  } finally {
    lock.releaseLock();
  }
}

function registerConnection(spreadsheet) {
  const properties = PropertiesService.getScriptProperties();
  properties.setProperty('SPREADSHEET_ID', spreadsheet.getId());
  if (SETUP_TOKEN) {
    properties.setProperty('INVENTORY_TOKEN', SETUP_TOKEN);
  } else if (!properties.getProperty('INVENTORY_TOKEN')) {
    properties.setProperty('INVENTORY_TOKEN', Utilities.getUuid() + Utilities.getUuid());
  }
}

function getInventoryTab(spreadsheet) {
  const sheet = spreadsheet.getSheets().find(tab => tab.getSheetId() === TAB_ID);
  if (!sheet) throw new Error('Tab inventaris tidak ditemukan.');
  const [headings] = sheet.getRange(1, 1, 1, HEADERS.length).getDisplayValues();
  if (HEADERS.some((heading, index) => heading !== headings[index].trim())) {
    throw new Error('Periksa susunan judul kolom pada baris pertama.');
  }
  return sheet;
}

function doPost(event) {
  let request;
  try {
    request = JSON.parse(event.postData.contents);
  } catch {
    return asJson({ok: false});
  }

  const properties = PropertiesService.getScriptProperties();
  const token = properties.getProperty('INVENTORY_TOKEN');
  if (!token || request?.token !== token) return asJson({ok: false});

  const lock = LockService.getScriptLock();
  try {
    lock.waitLock(10000);
    const spreadsheet = SpreadsheetApp.openById(properties.getProperty('SPREADSHEET_ID'));
    const sheet = getInventoryTab(spreadsheet);
    const rows = inventoryRows(sheet);
    if (request.action === 'list') {
      return asJson({ok: true, items: rows.map(({row, ...item}) => item).sort((a, b) => a.id - b.id)});
    }

    const error = mutate(sheet, rows, request, properties);
    SpreadsheetApp.flush();
    return asJson(error ? {ok: false, validation: error} : {ok: true});
  } catch (error) {
    console.error(error.message);
    return asJson({ok: false});
  } finally {
    if (lock.hasLock()) lock.releaseLock();
  }
}

function inventoryRows(sheet) {
  const length = sheet.getLastRow() - 1;
  if (length < 1) return [];

  return sheet.getRange(2, 1, length, 5).getValues().flatMap(([id, code, name, quantity, condition], index) => {
    if (!/^\d+$/.test(String(id)) || Number(id) < 1 || !String(code).trim()) return [];
    return [{id: Number(id), code: String(code), name: String(name), quantity: Number(quantity), condition: String(condition), row: index + 2}];
  });
}

function mutate(sheet, rows, request, properties) {
  const {action, item, item_id: id} = request;
  if (!['create', 'update', 'delete'].includes(action)) return 'Aksi tidak valid.';
  const current = rows.find(row => row.id === id);
  if (action !== 'create' && !current) return 'Barang sudah tidak tersedia.';
  if (action === 'delete') {
    sheet.deleteRow(current.row);
    return '';
  }

  if (!item || typeof item.code !== 'string' || !/^[A-Z0-9-]{2,20}$/.test(item.code) ||
      typeof item.name !== 'string' || !item.name.trim() || Array.from(item.name).length > 100 ||
      item.name.startsWith('=') || !Number.isInteger(item.quantity) || item.quantity < 0 ||
      item.quantity > 9999999 || !['Baik', 'Rusak'].includes(item.condition)) {
    return 'Periksa kembali isian barang.';
  }
  if (rows.some(row => row.code.toUpperCase() === item.code && row.id !== current?.id)) {
    return 'Kode barang sudah digunakan.';
  }

  if (action === 'update') {
    sheet.getRange(current.row, 2, 1, 4).setValues([[item.code, item.name, item.quantity, item.condition]]);
    return '';
  }

  const lastId = rows.reduce((largest, row) => Math.max(largest, row.id), Number(properties.getProperty('LAST_ITEM_ID') || 0));
  const lastRow = rows.reduce((largest, row) => Math.max(largest, row.row), 1);
  const newId = lastId + 1;
  properties.setProperty('LAST_ITEM_ID', String(newId));
  sheet.insertRowsAfter(lastRow, 1);
  sheet.getRange(lastRow + 1, 1, 1, 5).setValues([[newId, item.code, item.name, item.quantity, item.condition]]);
  return '';
}

function asJson(value) {
  return ContentService.createTextOutput(JSON.stringify(value)).setMimeType(ContentService.MimeType.JSON);
}
