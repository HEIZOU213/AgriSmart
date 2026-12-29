from sidik import sidik_dataset_v1
def test_vektor_uji():
    rows = [("stok_bibit", "Ada bibit?"), ("harga_produk", "Berapa harga durian?")]
    assert sidik_dataset_v1(rows) == "v1:70bc9fffb6c0fe2ea741454861ff57cbb4eb3fef8654b4ae472cf2f3a2c1bcbf"
if __name__ == "__main__":
    test_vektor_uji(); print("sidik v1 OK")
