from PIL import Image, ImageFilter

ship_path = r"C:\Users\fikri\OneDrive\Documents\program sejauh ini\cargotracer\public\images\transports\sea_freight_ship.png"
img = Image.open(ship_path).convert("RGBA")

r, g, b, a = img.split()

# Erode alpha channel slightly by applying MinFilter(3) to remove white halo edge
eroded_alpha = a.filter(ImageFilter.MinFilter(3))
smooth_alpha = eroded_alpha.filter(ImageFilter.GaussianBlur(0.4))

cleaned_img = Image.merge("RGBA", (r, g, b, smooth_alpha))
cleaned_img.save(ship_path, "PNG")
print("Cleaned sea_freight_ship.png saved! Size:", cleaned_img.size)
