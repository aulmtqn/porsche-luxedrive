package tiles;

import main.GamePanel;

import javax.imageio.ImageIO;
import java.awt.Graphics2D;
import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.awt.image.BufferedImage;
import java.util.HashMap;

public class TileManager {

    GamePanel gp;
    public Tile[] tile;
    public int[][] mapTileNum; // Tambahan 1: Array 2D untuk menyimpan angka map
    public int[][] obstacleTileNum;

    public int currentFloor = 1;
    private int nextDynamicTileId = 100;
    private HashMap<String, Integer> rotatedTileCache = new HashMap<>();

    public TileManager(GamePanel gp) {
        this.gp = gp;
        tile = new Tile[256];

        // Mengambil ukuran dari GamePanel (16 kolom x 12 baris)
        mapTileNum = new int[gp.maxWorldCol][gp.maxWorldRow];
        obstacleTileNum = new int[gp.maxWorldCol][gp.maxWorldRow];

        getTileImage();

        // Membaca file map txt
        loadMap("/maps/building01.txt");
        loadObstacleMap("/maps/building01_obstacle.txt");
    }

    public void getTileImage() {
        try {
            tile[0] = new Tile();
            tile[0].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/basicGrass.png"));

            tile[1] = new Tile();
            tile[1].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/basicWall.png"));
            tile[1].collision = true;

            tile[2] = new Tile();
            tile[2].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/basicWater.png"));
            tile[2].collision = true;


            // Side Decor
            tile[14] = new Tile();
            tile[14].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_decor_right.png"));

            tile[37] = new Tile();
            tile[37].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_decor1_down.png"));

            tile[38] = new Tile();
            tile[38].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_decor2_down.png"));
            tile[38].collision = true;

            tile[39] = new Tile();
            tile[39].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_decor3_down.png"));
            tile[39].collision = true;

            // Stairs
            tile[16] = new Tile();
            tile[16].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/stair_2.png"));

            tile[57] = new Tile();
            tile[57].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/stair_1.png"));

            // Barricades (Collision = true)
            tile[17] = new Tile();
            tile[17].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/barricade_1.png"));
            tile[17].collision = true;

            tile[18] = new Tile();
            tile[18].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/barricade_2.png"));
            tile[18].collision = true;

            // Doors
            tile[19] = new Tile();
            tile[19].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/door_closed.png"));
            tile[19].collision = true;

            tile[20] = new Tile();
            tile[20].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/door_opened.png"));

            tile[21] = new Tile();
            tile[21].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/door_opened2.png"));

            tile[40] = new Tile();
            tile[40].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_door1_left.png"));

            tile[41] = new Tile();
            tile[41].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_door2_left.png"));

            // Normal Paths
            tile[22] = new Tile();
            tile[22].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_1.png"));

            tile[23] = new Tile();
            tile[23].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_2.png"));

            tile[24] = new Tile();
            tile[24].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_3.png"));

            tile[25] = new Tile();
            tile[25].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_4.png"));

            tile[26] = new Tile();
            tile[26].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_5.png"));

            tile[27] = new Tile();
            tile[27].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_6.png"));

            tile[28] = new Tile();
            tile[28].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_7.png"));

            tile[29] = new Tile();
            tile[29].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_8.png"));

            tile[30] = new Tile();
            tile[30].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_9.png"));

            tile[31] = new Tile();
            tile[31].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_10.png"));

            // Water Paths (Collision = true)
            tile[32] = new Tile();
            tile[32].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_water1.png"));
            tile[32].collision = true;

            tile[33] = new Tile();
            tile[33].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/path_water2.png"));
            tile[33].collision = true;

            tile[42] = new Tile();
            tile[42].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path_water_down.png"));
            tile[42].collision = true;

            // Seng / Zinc Fences (Collision = true)
            tile[34] = new Tile();
            tile[34].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/seng_1.png"));
            tile[34].collision = true;

            tile[35] = new Tile();
            tile[35].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/seng_2.png"));
            tile[35].collision = true;

            tile[36] = new Tile();
            tile[36].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/seng_3.png"));
            tile[36].collision = true;

            // Side Paths
            tile[15] = new Tile();
            tile[15].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path4_right.png"));

            tile[43] = new Tile();
            tile[43].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path1_down.png"));
            tile[43].collision = true;

            tile[44] = new Tile();
            tile[44].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path1_left.png"));

            tile[45] = new Tile();
            tile[45].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path1_right.png"));

            tile[46] = new Tile();
            tile[46].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path2_down.png"));
            tile[46].collision = true;

            tile[47] = new Tile();
            tile[47].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path2_left.png"));

            tile[48] = new Tile();
            tile[48].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path2_right.png"));

            tile[49] = new Tile();
            tile[49].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path3_down.png"));
            tile[49].collision = true;

            tile[50] = new Tile();
            tile[50].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path3_right.png"));

            tile[51] = new Tile();
            tile[51].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path4_down.png"));

            tile[52] = new Tile();
            tile[52].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path5_down.png"));

            tile[53] = new Tile();
            tile[53].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path6_down.png"));

            tile[54] = new Tile();
            tile[54].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_path7_down.png"));

            // Walls (Collision = true)
            tile[55] = new Tile();
            tile[55].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_wall1_left.png"));
            tile[55].collision = true;

            tile[58] = new Tile();
            tile[58].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_1.png"));
            tile[58].collision = true;

            tile[59] = new Tile();
            tile[59].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_2.png"));
            tile[59].collision = true;

            tile[60] = new Tile();
            tile[60].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_3.png"));
            tile[60].collision = true;

            tile[61] = new Tile();
            tile[61].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_4.png"));
            tile[61].collision = true;

            tile[62] = new Tile();
            tile[62].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_5.png"));
            tile[62].collision = true;

            tile[63] = new Tile();
            tile[63].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_6.png"));
            tile[63].collision = true;

            tile[64] = new Tile();
            tile[64].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_7.png"));
            tile[64].collision = true;

            tile[65] = new Tile();
            tile[65].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_8.png"));
            tile[65].collision = true;

            tile[66] = new Tile();
            tile[66].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/wall_9.png"));
            tile[66].collision = true;

            // Windows (Collision = true)
            tile[56] = new Tile();
            tile[56].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/side_window1_left.png"));
            tile[56].collision = true;

            tile[67] = new Tile();
            tile[67].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/window_1.png"));
            tile[67].collision = true;

            tile[68] = new Tile();
            tile[68].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/window_2.png"));
            tile[68].collision = true;

            tile[69] = new Tile();
            tile[69].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/buildingTexture/window_3.png"));
            tile[69].collision = true;

            // 70 = land
            tile[70] = new Tile();
            tile[70].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land.png"));

// 71 = land cliff (collision)
            tile[71] = new Tile();
            tile[71].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land_cliff.png"));
            tile[71].collision = true;

// 72 = land cliff corner (collision)
            tile[72] = new Tile();
            tile[72].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land_cliff_corner.png"));
            tile[72].collision = true;

// 73 = land cliff2 (collision)
            tile[73] = new Tile();
            tile[73].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land_cliff2.png"));
            tile[73].collision = true;

// 74 = land2
            tile[74] = new Tile();
            tile[74].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land2.png"));

// 75 = land3
            tile[75] = new Tile();
            tile[75].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land3.png"));

// 76 = land4
            tile[76] = new Tile();
            tile[76].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land4.png"));

// 77 = land5
            tile[77] = new Tile();
            tile[77].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/land5.png"));

// 78 = pathrock1
            tile[78] = new Tile();
            tile[78].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/pathrock1.png"));

// 79 = pathrock2
            tile[79] = new Tile();
            tile[79].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/pathrock2.png"));

// 80 = pathrock3
            tile[80] = new Tile();
            tile[80].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/pathrock3.png"));

// 81 = pathrock4
            tile[81] = new Tile();
            tile[81].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/pathrock4.png"));

// 82 = pathrock5
            tile[82] = new Tile();
            tile[82].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/pathrock5.png"));

// 83 = tree stump
            tile[83] = new Tile();
            tile[83].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/tree_stump.png"));

// 84 = tree1
            tile[84] = new Tile();
            tile[84].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/tree1.png"));

// 85 = tree2
            tile[85] = new Tile();
            tile[85].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/tree2.png"));

// 86 = tree3
            tile[86] = new Tile();
            tile[86].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/tree3.png"));

// 87 = tree4
            tile[87] = new Tile();
            tile[87].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/tree4.png"));

// 88 = water sprite1 (collision)
            tile[88] = new Tile();
            tile[88].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/water_sprite1.png"));
            tile[88].collision = true;

// 89 = water sprite2 (collision)
            tile[89] = new Tile();
            tile[89].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/water_sprite2.png"));
            tile[89].collision = true;

// 90 = water sprite3 (collision)
            tile[90] = new Tile();
            tile[90].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/water_sprite3.png"));
            tile[90].collision = true;

// 91 = grave
            tile[91] = new Tile();
            tile[91].image = ImageIO.read(getClass().getResourceAsStream("/basicTexture/grave.png"));


        } catch(Exception e) {
            e.printStackTrace();
        }
    }
    public BufferedImage rotateImage(BufferedImage originalImage, int angle) {
        int width = originalImage.getWidth();
        int height = originalImage.getHeight();

        // Gunakan TYPE_INT_ARGB agar transparan tetap terjaga
        BufferedImage rotatedImage = new BufferedImage(width, height, BufferedImage.TYPE_INT_ARGB);
        Graphics2D g2 = rotatedImage.createGraphics();

        g2.rotate(Math.toRadians(angle), width / 2.0, height / 2.0);
        g2.drawImage(originalImage, 0, 0, null);
        g2.dispose();

        return rotatedImage;
    }

    // Fungsi untuk membaca angka dari file text (.txt) — ukuran map bebas
    public void loadMap(String filePath) {
        try {
            // Reset semua tile ke -1 (void/kosong) dulu
            for (int c = 0; c < gp.maxWorldCol; c++)
                for (int r = 0; r < gp.maxWorldRow; r++)
                    mapTileNum[c][r] = -1;

            InputStream is = getClass().getResourceAsStream(filePath);
            BufferedReader br = new BufferedReader(new InputStreamReader(is));

            String line;
            int row = 0;
            while ((line = br.readLine()) != null && row < gp.maxWorldRow) {
                line = line.trim();
                if (line.isEmpty()) continue;

                // KODE BARU DENGAN LOGIKA ROTASI
                String[] numbers = line.split("\\s+");
                for (int col = 0; col < numbers.length && col < gp.maxWorldCol; col++) {
                    String tileCode = numbers[col];

                    if (tileCode.contains("_R")) {
                        // 1. Cek apakah tile rotasi ini sudah pernah dibuat sebelumnya
                        if (rotatedTileCache.containsKey(tileCode)) {
                            mapTileNum[col][row] = rotatedTileCache.get(tileCode);
                        } else {
                            // 2. Jika belum, pisahkan teksnya (contoh: "90" dan "270")
                            String[] parts = tileCode.split("_R");
                            int baseId = Integer.parseInt(parts[0]);
                            int angle = Integer.parseInt(parts[1]);

                            // 3. Pastikan tile aslinya ada dan slot array belum penuh (kapasitas 256)
                            if (tile[baseId] != null && nextDynamicTileId < tile.length) {
                                // 4. Buat Tile baru secara dinamis
                                Tile newTile = new Tile();
                                newTile.image = rotateImage(tile[baseId].image, angle);
                                newTile.collision = tile[baseId].collision; // Warisi collision (tabrakan) dari tile asli

                                // 5. Simpan ke dalam array Tile dan Cache
                                tile[nextDynamicTileId] = newTile;
                                rotatedTileCache.put(tileCode, nextDynamicTileId);

                                // 6. Tulis ID barunya ke dalam map dunia
                                mapTileNum[col][row] = nextDynamicTileId;
                                nextDynamicTileId++;
                            } else {
                                // Jika error/penuh, fallback ke tile aslinya tanpa diputar
                                mapTileNum[col][row] = baseId;
                            }
                        }
                    } else {
                        // Jika format normal berupa angka biasa (misal "58" atau "24")
                        mapTileNum[col][row] = Integer.parseInt(tileCode);
                    }
                }
                row++;
            }
            br.close();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    // Tambahan 3: Fungsi untuk menggambar tile ke layar
    public void draw(Graphics2D g2) {
        int worldCol = 0;
        int worldRow = 0;

        while (worldCol < gp.maxWorldCol && worldRow < gp.maxWorldRow) {
            int tileNum = mapTileNum[worldCol][worldRow];
            int worldX = worldCol * gp.tileSize;
            int worldY = worldRow * gp.tileSize;
            int screenX = worldX - gp.getPlayer().x + gp.getPlayer().screenX;
            int screenY = worldY - gp.getPlayer().y + gp.getPlayer().screenY;

            if (worldX + gp.tileSize > gp.getPlayer().x - gp.getPlayer().screenX &&
                    worldX - gp.tileSize < gp.getPlayer().x + gp.getPlayer().screenX &&
                    worldY + gp.tileSize > gp.getPlayer().y - gp.getPlayer().screenY &&
                    worldY - gp.tileSize < gp.getPlayer().y + gp.getPlayer().screenY) {

                if (tileNum != -1 && tile[tileNum] != null) {
                    g2.drawImage(tile[tileNum].image, screenX, screenY, gp.tileSize, gp.tileSize, null);
                }
            }
            worldCol++;
            if (worldCol == gp.maxWorldCol) {
                worldCol = 0;
                worldRow++;
            }
        }
    }
    public void drawObstacle(Graphics2D g2) {
        int worldCol = 0;
        int worldRow = 0;

        while (worldCol < gp.maxWorldCol && worldRow < gp.maxWorldRow) {
            int obsNum = obstacleTileNum[worldCol][worldRow];
            int worldX = worldCol * gp.tileSize;
            int worldY = worldRow * gp.tileSize;
            int screenX = worldX - gp.getPlayer().x + gp.getPlayer().screenX;
            int screenY = worldY - gp.getPlayer().y + gp.getPlayer().screenY;

            if (worldX + gp.tileSize > gp.getPlayer().x - gp.getPlayer().screenX &&
                    worldX - gp.tileSize < gp.getPlayer().x + gp.getPlayer().screenX &&
                    worldY + gp.tileSize > gp.getPlayer().y - gp.getPlayer().screenY &&
                    worldY - gp.tileSize < gp.getPlayer().y + gp.getPlayer().screenY) {

                if (obsNum != -1 && tile[obsNum] != null) {
                    g2.drawImage(tile[obsNum].image, screenX, screenY, gp.tileSize, gp.tileSize, null);
                }
            }
            worldCol++;
            if (worldCol == gp.maxWorldCol) {
                worldCol = 0;
                worldRow++;
            }
        }
    }

    /** Cek apakah tile di col/row adalah collision (termasuk void = -1) */
    public boolean isCollision(int col, int row) {
        if (col < 0 || col >= gp.maxWorldCol || row < 0 || row >= gp.maxWorldRow) return true;

        // Hanya cek tabrakan di MAP DASAR (Z0)
        int num = mapTileNum[col][row];
        if (num == -1) return true;
        if (tile[num] != null && tile[num].collision) return true;

        // Map Obstacle (Z2) sama sekali tidak dicek collision-nya (pohon tembus)
        return false;
    }

    public void switchFloor(int stairCol, int stairRow) {

        // Kalkulasi posisi spawn: 1 tile ke kiri (-1) dan 1 tile ke bawah (+1)
        int targetCol = stairCol - 1;
        int targetRow = stairRow + 1;

        // Ubah kolom/baris kembali menjadi koordinat dunia asli (X dan Y)
        int spawnX = targetCol * gp.tileSize;
        int spawnY = targetRow * gp.tileSize;

        if (currentFloor == 1) {
            currentFloor = 2;
            loadMap("/maps/building01_floor2.txt");

            gp.getPlayer().x = spawnX;
            gp.getPlayer().y = spawnY;

            // Tandai perpindahan floor — akan dieksekusi setelah update loop selesai
            // agar tidak terjadi ConcurrentModificationException saat iterasi zombie
            gp.requestFloorSwitch(2);

            System.out.println("Teleport ke Lantai 2 di koordinat: " + spawnX + ", " + spawnY);

        } else if (currentFloor == 2) {
            currentFloor = 1;
            loadMap("/maps/building01.txt");

            gp.getPlayer().x = spawnX;
            gp.getPlayer().y = spawnY;

            // Tandai perpindahan floor — akan dieksekusi setelah update loop selesai
            gp.requestFloorSwitch(1);

            System.out.println("Teleport ke Lantai 1 di koordinat: " + spawnX + ", " + spawnY);
        }
    }
    public void loadObstacleMap(String filePath) {
        try {
            // Bersihkan map obstacle menjadi -1 (kosong) terlebih dahulu
            for (int c = 0; c < gp.maxWorldCol; c++) {
                for (int r = 0; r < gp.maxWorldRow; r++) {
                    obstacleTileNum[c][r] = -1;
                }
            }

            InputStream is = getClass().getResourceAsStream(filePath);
            BufferedReader br = new BufferedReader(new InputStreamReader(is));

            String line;
            int row = 0;
            while ((line = br.readLine()) != null && row < gp.maxWorldRow) {
                line = line.trim();
                if (line.isEmpty()) continue;

                String[] numbers = line.split("\\s+");
                for (int col = 0; col < numbers.length && col < gp.maxWorldCol; col++) {
                    int id = Integer.parseInt(numbers[col]);

                    // Kita anggap angka 0 dan -1 adalah "KOSONG/TIDAK ADA POHON"
                    if (id != 0 && id != -1) {
                        obstacleTileNum[col][row] = id;
                    }
                }
                row++;
            }
            br.close();
        } catch (Exception e) {
            System.out.println("Gagal memuat obstacle map: " + filePath);
        }
    }
}