"""
สร้างแม่แบบนำเข้า MEDCAS (medfix-import-template.xlsx) — 2.9.2 · ชื่อหัวแผ่นเป็น MEDCAS ตั้งแต่ 2.15.16
รัน:  python3 resources/templates/build_import_template.py <types.json> <out.xlsx>
types.json = รายชื่อประเภทสินทรัพย์ที่เปิดใช้ (type_name, type_group) จากฐานข้อมูล
หัวตารางต้องตรงกับ InventoryImportController::TEMPLATE_COLUMNS (มีเทสต์เฝ้า)
"""
import json, sys
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.utils import get_column_letter
from openpyxl.worksheet.datavalidation import DataValidation

types = [t['type_name'] for t in json.load(open(sys.argv[1], encoding='utf-8'))]
out = sys.argv[2]

TEAL, TEAL_D, AMBER, ROSE = '0C7187', '0A5566', 'F59E0B', 'E11D48'
FONT = 'Tahoma'
thin = Side(style='thin', color='CBD5E1')
BOX = Border(left=thin, right=thin, top=thin, bottom=thin)

# (หัวตาราง, ความกว้าง, ชนิด: key=ใช้จับคู่ · req=ต้องกรอก · '' , ช่องในระบบ, ค่าที่ใช้ได้, ค่าตัวอย่าง, ข้อความ?)
COLS = [
    ('ลำดับ', 8, '', '-', 'ตัวเลขอะไรก็ได้', 'ตัวอย่าง', False),
    ('สถานที่ติดตั้งอุปกรณ์', 22, 'req', 'หน่วยผู้ใช้', 'ชื่อกอง/แผนก (จับคู่กับหน่วยในระบบตอนตรวจตัวอย่าง)', 'กองบริการ', True),
    ('ชื่อเครื่องคอมพิวเตอร์ (Computer Name)', 20, 'key', 'ชื่อเครื่อง', 'ใช้จับคู่เครื่องเดิม ลำดับ 3', 'MED-SV-001-D', True),
    ('หมายเลขพัสดุ ทอ.', 18, '', 'เลขครุภัณฑ์', 'ตัวเลขยาว ๆ ได้ ไม่กลายเป็น E+12', '7021358450000', True),
    ('Serial number', 18, 'key', 'หมายเลขซีเรียล', 'ใช้จับคู่เครื่องเดิม ลำดับ 1', 'SN0000TEST', True),
    ('ยี่ห้อของอุปกรณ์', 14, '', 'ยี่ห้อ', 'ไม่มีในระบบจะสร้างให้', 'HP', True),
    ('ชนิดเครื่องคอมพิวเตอร์', 40, 'req', 'ประเภทสินทรัพย์', 'เลือกจากรายการ · ไม่ตรงรายการ พิมพ์ชื่ออุปกรณ์เองได้ (เช่น Monitor) ระบบจัดเป็น "อื่นๆ"', 'เครื่องคอมพิวเตอร์ สำหรับงานสำนักงาน', True),
    ('รุ่นของอุปกรณ์', 18, '', 'รุ่น', '-', 'ProDesk 400 G7', True),
    ('ยี่ห้อ และรุ่น CPU', 18, '', 'CPU', 'ใช้ช่วยจัดประเภทคอมที่ไม่ระบุชนิด', 'Intel Core i5', True),
    ('ความเร็วสัญญาณนาฬิกา (หน่วยระบุเป็น GHz)', 14, '', 'ความเร็ว CPU (GHz)', 'ตัวเลข', '3.1', True),
    ('MAC Address', 22, 'key', 'MAC Address', 'ใช้จับคู่เครื่องเดิม ลำดับ 2 · หลายตัวคั่นด้วย /', 'AA-BB-CC-DD-EE-FF', True),
    ('เครื่องข่ายที่ใช้ (ภายใน ทอ./ภายนอก ทอ.)', 16, '', 'เครือข่ายที่ใช้', 'ภายใน ทอ. / ภายนอก ทอ.', 'ภายนอก ทอ.', True),
    ('ประเภทของ RAM', 12, '', 'RAM', 'DDR2 – DDR5', 'DDR4', True),
    ('ความจุของ RAM (GB)', 12, '', 'ความจุ RAM (GB)', 'ตัวเลข', '8', True),
    ('ประเภท Harddisk', 12, '', 'ประเภทหน่วยความจำ', 'HDD / SSD / HDD+SSD (M.2, NVMe นับเป็น SSD)', 'SSD', True),
    ('ความจุของ Harddisk', 12, '', 'ขนาดหน่วยความจำ (GB)', 'ตัวเลข', '512', True),
    ('ชื่อระบบปฏิบัติการ', 16, '', 'ระบบปฏิบัติการ', '-', 'Windows 11', True),
    ('ลิขสิทธิ์ของระบบปฏิบัติการ', 12, '', 'ลิขสิทธิ์ OS', 'มี / ไม่มี', 'มี', True),
    ('ชื่อโปรแกรมสำนักงาน', 16, '', 'MS Office', '-', 'MS-Office 2021', True),
    ('ลิขสิทธิ์ของโปรแกรมสำนักงาน', 12, '', 'ลิขสิทธิ์ MS Office', 'มี / ไม่มี', 'มี', True),
    ('ชื่อโปรแกรมป้องกันไวรัส', 16, '', 'โปรแกรมป้องกันไวรัส', '-', 'Deep instinct', True),
    ('ลิขสิทธิ์ของโปรแกรมป้องกันไวรัส', 12, '', 'ลิขสิทธิ์โปรแกรมป้องกันไวรัส', 'มี / ไม่มี', 'มี', True),
    ('คอมพิวเตอร์จากโครงการ', 26, '', 'โครงการจัดซื้อ', 'ไม่มีในระบบจะสร้างให้', 'โครงการจัดหาคอมพิวเตอร์ปี 68', True),
    ('ปีที่ติดตั้ง', 10, '', 'วันที่ติดตั้ง', 'ปี พ.ศ. หรือ ค.ศ. 4 หลัก', '2568', True),
    ('ผู้รับผิดชอบ', 24, '', 'ผู้ถือครอง', 'ยศ ชื่อ สกุล', 'จ.อ. ตัวอย่าง ทดสอบ', True),
    ('โทรศัพท์ติดต่อผู้ที่รับผิดชอบเครื่อง', 16, '', 'เบอร์โทรติดต่อ', 'เลข 0 ข้างหน้าไม่หาย', '0812345678', True),
    ('ประเภทการใช้งาน', 20, '', 'ประเภทการใช้งาน', 'เลือกจากรายการ', 'ธุรการ(ทั่วไป)', True),
    ('สถานภาพ', 12, '', 'สถานะการใช้งาน', 'ใช้งาน / ไม่ใช้งาน', 'ใช้งาน', True),
    ('หมายเหตุ', 24, '', 'รายละเอียดเพิ่มเติม', 'ใช้กับเครื่องใหม่เท่านั้น', 'เครื่องราชการ', True),
]
GROUPS = [(1, 8, 'ข้อมูลเครื่อง', TEAL), (9, 16, 'สเปกและเครือข่าย', '3AA7C4'), (17, 22, 'ซอฟต์แวร์และลิขสิทธิ์', '14B8A6'),
          (23, 24, 'ที่มา', '64748B'), (25, 29, 'ผู้ถือครองและการใช้งาน', '7C3AED')]
LISTS = {
    'type': types,
    'net': ['ภายใน ทอ.', 'ภายนอก ทอ.'],
    'ram': ['DDR2', 'DDR3', 'DDR4', 'DDR5'],
    'disk': ['HDD', 'SSD', 'HDD+SSD'],
    'lic': ['มี', 'ไม่มี'],
    'usage': ['ธุรการ(ทั่วไป)', 'ห้องตรวจ', 'ห้องตรวจ + ระบบคิว', 'หอผู้ป่วย', 'หอผู้ป่วยใน', 'ห้องผ่าตัด'],
    'status': ['ใช้งาน', 'ไม่ใช้งาน'],
}
COL_LIST = {7: 'type', 12: 'net', 13: 'ram', 15: 'disk', 18: 'lic', 20: 'lic', 22: 'lic', 27: 'usage', 28: 'status'}
HEADER_ROW, EXAMPLE_ROW, FIRST, LAST = 4, 5, 6, 3000
N = len(COLS)

wb = Workbook()
ws = wb.active
ws.title = 'COMPUTER'
ws.sheet_view.showGridLines = True
ws.sheet_view.zoomScale = 90

# แถว 1–2: ชื่อแม่แบบ + วิธีใช้สั้น ๆ
ws.merge_cells(start_row=1, start_column=1, end_row=1, end_column=N)
ws.cell(1, 1, 'แม่แบบนำเข้าสินทรัพย์ · MEDCAS ระบบรวบรวมครุภัณฑ์สายสื่อสาร').font = Font(name=FONT, size=16, bold=True, color=TEAL_D)
ws.cell(1, 1).alignment = Alignment(vertical='center')
ws.row_dimensions[1].height = 30
ws.merge_cells(start_row=2, start_column=1, end_row=2, end_column=N)
ws.cell(2, 1, '1) กรอก 1 แถวต่อ 1 เครื่อง เริ่มแถวที่ 6     2) หัวสีส้ม = ใช้จับคู่เครื่องเดิม ต้องมีอย่างน้อย 1 ช่อง     '
              '3) หัวขีดแดง = ต้องกรอก     4) ห้ามแก้ชื่อหัวตาราง     5) แถวสีเทาคือตัวอย่าง ระบบข้ามให้เอง     '
              '6) อ่านคำอธิบายทุกช่องที่แผ่น "วิธีกรอก"')
ws.cell(2, 1).font = Font(name=FONT, size=10, color='334155')
ws.cell(2, 1).alignment = Alignment(vertical='center', wrap_text=False)
ws.cell(2, 1).fill = PatternFill('solid', fgColor='E6F4F6')
ws.row_dimensions[2].height = 24

# แถว 3: หัวกลุ่ม
for c1, c2, label, color in GROUPS:
    ws.merge_cells(start_row=3, start_column=c1, end_row=3, end_column=c2)
    cell = ws.cell(3, c1, label)
    cell.font = Font(name=FONT, size=10, bold=True, color='FFFFFF')
    cell.fill = PatternFill('solid', fgColor=color)
    cell.alignment = Alignment(horizontal='center', vertical='center')
    for c in range(c1, c2 + 1):
        ws.cell(3, c).fill = PatternFill('solid', fgColor=color)
ws.row_dimensions[3].height = 20

# แถว 4: หัวตาราง · แถว 5: ตัวอย่าง
for i, (head, width, kind, _f, _v, example, is_text) in enumerate(COLS, start=1):
    letter = get_column_letter(i)
    ws.column_dimensions[letter].width = width
    h = ws.cell(HEADER_ROW, i, head)
    h.font = Font(name=FONT, size=10, bold=True, color='1F2937' if kind == 'key' else 'FFFFFF')  # ตัวเข้มบนสีส้มอ่านง่ายกว่า
    h.fill = PatternFill('solid', fgColor=AMBER if kind == 'key' else TEAL_D)
    h.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
    h.border = Border(left=thin, right=thin, top=thin, bottom=Side(style='thick', color=ROSE) if kind in ('req', 'key') else thin)
    e = ws.cell(EXAMPLE_ROW, i, example)
    e.font = Font(name=FONT, size=10, italic=True, color='64748B')
    e.fill = PatternFill('solid', fgColor='F1F5F9')
    e.border = BOX
    e.alignment = Alignment(vertical='center')
    if is_text:
        e.number_format = '@'
    # แถวกรอกข้อมูล: ช่องที่เป็นเลขยาว/เลข 0 นำหน้า ตั้งเป็นข้อความ
    for r in range(FIRST, LAST + 1):
        cell = ws.cell(r, i)
        if is_text:
            cell.number_format = '@'
        if r <= FIRST + 199:
            cell.border = BOX
            cell.font = Font(name=FONT, size=10)
ws.row_dimensions[HEADER_ROW].height = 62
ws.freeze_panes = ws.cell(FIRST, 4)   # ค้างหัวตาราง + ลำดับ/สถานที่/ชื่อเครื่อง
ws.auto_filter.ref = f'A{HEADER_ROW}:{get_column_letter(N)}{LAST}'

# แผ่นรายการ (ซ่อน) สำหรับ dropdown
ls = wb.create_sheet('รายการ')
refs = {}
for col, (key, values) in enumerate(LISTS.items(), start=1):
    ls.cell(1, col, key)
    for r, v in enumerate(values, start=2):
        ls.cell(r, col, v)
    L = get_column_letter(col)
    refs[key] = f"'รายการ'!${L}$2:${L}${len(values) + 1}"
ls.sheet_state = 'hidden'

for col, key in COL_LIST.items():
    dv = DataValidation(type='list', formula1=refs[key], allow_blank=True, showErrorMessage=True, errorStyle='warning',
                        errorTitle='ไม่ตรงรายการ', error='ค่านี้ไม่อยู่ในรายการ — ถ้าตั้งใจกด Yes ได้ (ระบบจะจัดให้ตอนตรวจตัวอย่าง)',
                        showInputMessage=True, promptTitle=COLS[col - 1][3], prompt='เลือกจากรายการ หรือพิมพ์เองได้')
    L = get_column_letter(col)
    dv.add(f'{L}{EXAMPLE_ROW}:{L}{LAST}')
    ws.add_data_validation(dv)

# แผ่นวิธีกรอก
g = wb.create_sheet('วิธีกรอก')
g.sheet_view.showGridLines = False
g.column_dimensions['A'].width = 6
g.column_dimensions['B'].width = 40
g.column_dimensions['C'].width = 26
g.column_dimensions['D'].width = 16
g.column_dimensions['E'].width = 56
g.column_dimensions['F'].width = 30
g.merge_cells('A1:F1')
g['A1'] = 'วิธีกรอกแม่แบบนำเข้าสินทรัพย์'
g['A1'].font = Font(name=FONT, size=16, bold=True, color=TEAL_D)
steps = [
    '1. กรอกในแผ่น "COMPUTER" เริ่มแถวที่ 6 · 1 แถว = 1 เครื่อง · ห้ามเปลี่ยนชื่อแผ่นและชื่อหัวตาราง',
    '2. ระบบหาเครื่องเดิมจาก Serial number → MAC Address → ชื่อเครื่อง ตามลำดับ (ต้องมีอย่างน้อย 1 ช่อง)',
    '3. เจอเครื่องเดิม = อัปเดตข้อมูล (ไม่ย้ายหน่วย) · ไม่เจอ = เพิ่มเครื่องใหม่ · ระบบไม่ลบเครื่องที่ไม่มีในไฟล์',
    '4. บันทึกเป็น .xlsx แล้วอัปโหลดที่เมนู นำเข้าไฟล์ → ตรวจตัวอย่าง → จับคู่หน่วย → กดยืนยัน',
    '5. แถวสีเทา (ลำดับ = ตัวอย่าง) ระบบข้ามให้เอง ไม่ต้องลบ',
]
for r, text in enumerate(steps, start=3):
    g.merge_cells(start_row=r, start_column=1, end_row=r, end_column=6)
    g.cell(r, 1, text).font = Font(name=FONT, size=11, color='334155')
TOP = 3 + len(steps) + 1
for c, h in enumerate(['คอลัมน์', 'หัวตารางในไฟล์', 'ช่องในระบบ', 'ต้องกรอก?', 'ค่าที่ใช้ได้ / หมายเหตุ', 'ค่าตัวอย่าง'], start=1):
    cell = g.cell(TOP, c, h)
    cell.font = Font(name=FONT, size=10, bold=True, color='FFFFFF')
    cell.fill = PatternFill('solid', fgColor=TEAL_D)
    cell.alignment = Alignment(horizontal='center', vertical='center')
    cell.border = BOX
KIND = {'key': 'ใช้จับคู่', 'req': 'ต้องกรอก', '': '-'}
for i, (head, _w, kind, field, allowed, example, _t) in enumerate(COLS, start=1):
    r = TOP + i
    row = [get_column_letter(i), head, field, KIND[kind], allowed, '-' if example == 'ตัวอย่าง' else example]
    for c, v in enumerate(row, start=1):
        cell = g.cell(r, c, v)
        cell.font = Font(name=FONT, size=10, bold=(c == 4 and kind != ''), color=('B45309' if kind == 'key' else ROSE) if (c == 4 and kind) else '0F172A')
        cell.alignment = Alignment(vertical='center', wrap_text=True)
        cell.border = BOX
        cell.number_format = '@'
        if i % 2 == 0:
            cell.fill = PatternFill('solid', fgColor='F8FAFC')
g.freeze_panes = g.cell(TOP + 1, 1)

for sheet in (ws, g):
    sheet.page_setup.orientation = 'landscape'
    sheet.page_setup.fitToWidth = 1
    sheet.page_setup.fitToHeight = 0
    sheet.sheet_properties.pageSetUpPr.fitToPage = True

wb.active = 0
wb.save(out)
print('saved', out)
