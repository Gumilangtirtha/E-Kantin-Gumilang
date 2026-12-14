from pathlib import Path
import re
base=Path(r"C:\TugasAkhirkelas11RPL\E-kantinGumi\app\src\main\java\com\example\ekantin\ui")
for p in base.rglob("*.kt"):
    for i,line in enumerate(p.read_text(encoding="utf-8",errors="ignore").splitlines(),1):
        if 'Text("' in line and "stringResource" not in line and "Log" not in line:
            s=line.strip()
            if re.search(r'Text\("[A-Za-z]{3,}',s):
                print(f"{p}:{i}:{s[:140]}")