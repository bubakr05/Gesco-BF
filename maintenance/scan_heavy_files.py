import os
import sys
import time
from fpdf import FPDF

def get_size_format(b, factor=1024, suffix="B"):
    """
    Scale bytes to its proper format
    e.g:
        1253656 => '1.20MB'
        1253656678 => '1.17GB'
    """
    for unit in ["", "K", "M", "G", "T", "P"]:
        if b < factor:
            return f"{b:.2f}{unit}{suffix}"
        b /= factor

def scan_directory(directory):
    file_list = []
    print(f"Scanning directory: {directory}...")
    for root, dirs, files in os.walk(directory):
        for file in files:
            path = os.path.join(root, file)
            try:
                # Get file size
                size = os.path.getsize(path)
                file_list.append({
                    "name": file,
                    "path": path,
                    "size": size,
                    "size_str": get_size_format(size)
                })
            except (PermissionError, OSError):
                continue
    
    # Sort files by size descending
    file_list.sort(key=lambda x: x['size'], reverse=True)
    return file_list

class PDFReport(FPDF):
    def header(self):
        self.set_font('helvetica', 'B', 15)
        self.cell(0, 10, 'Rapport des Fichiers Lourds - GESCO-BF', border=True, ln=1, align='C')
        self.ln(10)

    def footer(self):
        self.set_y(-15)
        self.set_font('helvetica', 'I', 8)
        self.cell(0, 10, f'Page {self.page_no()}/{{nb}}', align='C')

def generate_pdf_report(files, output_path):
    pdf = PDFReport()
    pdf.add_page()
    pdf.set_font("helvetica", size=11)
    
    # Table Header
    pdf.set_fill_color(200, 220, 255)
    pdf.cell(140, 10, "Nom du Fichier / Chemin", border=1, fill=True)
    pdf.cell(50, 10, "Taille", border=1, ln=1, fill=True, align='C')
    
    # Top 50 files
    for f in files[:50]:
        # Shorten path if too long
        display_path = f['path']
        if len(display_path) > 75:
            display_path = "..." + display_path[-72:]
            
        pdf.cell(140, 10, display_path, border=1)
        pdf.cell(50, 10, f['size_str'], border=1, ln=1, align='C')

    pdf.output(output_path)
    print(f"Report generated: {output_path}")

if __name__ == "__main__":
    import traceback
    
    # Absolute paths to avoid CWD issues with PHP exec()
    script_dir = os.path.dirname(os.path.abspath(__file__))
    log_file = os.path.join(script_dir, "scanner_debug.log")
    
    try:
        # Scan the www root (parent of 1gesco)
        root_to_scan = "C:\\wamp64\\www"
        report_name = f"rapport_poids_fichiers_{int(time.time())}.pdf"
        output_path = os.path.join(script_dir, report_name)
        
        # Collect data
        files = scan_directory(root_to_scan)
        
        # Generate report
        generate_pdf_report(files, output_path)
        
        print(f"\nScan Complete. Total files scanned: {len(files)}")
        print(f"Report: {output_path}")
        
    except Exception as e:
        with open(log_file, "a") as f:
            f.write(f"\n[{time.ctime()}] ERROR: {str(e)}\n")
            f.write(traceback.format_exc())
        print(f"ERROR: {str(e)}", file=sys.stderr)
        sys.exit(1)
