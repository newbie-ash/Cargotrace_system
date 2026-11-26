import subprocess
import os
import sys
from PIL import Image

chrome_path = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
edge_path = r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
browser = chrome_path if os.path.exists(chrome_path) else edge_path

temp_dir = os.environ.get("TEMP", r"C:\Users\fikri\AppData\Local\Temp")
target_dir = r"C:\Users\fikri\OneDrive\Documents\program sejauh ini\cargotracer\public\images\banners"
os.makedirs(target_dir, exist_ok=True)

banners = [
    (1, "banner_1_multimodal.png"),
    (2, "banner_2_fleet.png"),
    (3, "banner_3_terminal.png"),
    (4, "banner_4_eco.png"),
]

for bid, filename in banners:
    temp_png = os.path.join(temp_dir, f"raw_banner_{bid}.png")
    if os.path.exists(temp_png):
        os.remove(temp_png)

    url = f"http://127.0.0.1:8000/banner_maker/banner.html?id={bid}"
    cmd = [
        browser,
        "--headless=new",
        "--disable-gpu",
        "--no-sandbox",
        "--hide-scrollbars",
        "--window-size=1200,400",
        f"--screenshot={temp_png}",
        url
    ]
    print(f"Running for banner {bid}...")
    res = subprocess.run(cmd, capture_output=True, text=True, timeout=30)
    print("Return code:", res.returncode)

    if os.path.exists(temp_png):
        print(f"Success! Cropping {temp_png} -> {filename}")
        img = Image.open(temp_png)
        # Crop exactly 1200x400
        w = min(1200, img.width)
        h = min(400, img.height)
        cropped = img.crop((0, 0, w, h))
        dest_path = os.path.join(target_dir, filename)
        cropped.save(dest_path, "PNG")
        print(f"Saved to {dest_path} (size: {cropped.size})")
    else:
        print(f"Error: {temp_png} not found.")

print("All done!")
