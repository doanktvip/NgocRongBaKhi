package nro.repositories;

import java.sql.ResultSet;
import java.text.ParseException;
import java.text.SimpleDateFormat;
import java.util.Date;
import nro.data.LocalResultSet;
import nro.models.item.Item;
import nro.models.npc.DuaHauEgg;
import nro.models.npc.MabuEgg;
import nro.models.player.Fusion;
import nro.models.player.Pet;
import nro.models.player.Player;
import nro.models.skill.Skill;
import nro.services.ItemService;
import nro.utils.Logger;
import nro.models.skill.SkillUtil;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Sub-DAO chuyên trách nạp và tuần tự hóa (serialize) dữ liệu Đệ tử & Trứng ấp:
 * - pet: Thông tin, chỉ số, hành trang body, kỹ năng của đệ tử
 * - data_mabu_egg: Thời gian tạo và ấp trứng Ma Bư
 * - data_duahau_egg: Thời gian tạo và ấp trứng Dưa Hấu
 */
public class PlayerPetDAO {

    public static String serializeMabuEgg(MabuEgg me) {
        JSONArray arr = new JSONArray();
        if (me != null) {
            arr.add(me.lastTimeCreate);
            arr.add(me.timeDone);
        }
        return arr.toJSONString();
    }

    public static String serializeDuaHauEgg(DuaHauEgg dhe) {
        JSONArray arr = new JSONArray();
        if (dhe != null) {
            arr.add(dhe.lastTimeCreate);
            arr.add(dhe.timeDone);
        }
        return arr.toJSONString();
    }

    public static String serializePet(Player pl) {
        if (pl == null || pl.pet == null) {
            return "[]";
        }
        JSONArray arr = new JSONArray();

        // 1. petInfo: [typePet, gender, name, typeFusion, timeLeftFusion, status]
        JSONArray info = new JSONArray();
        info.add(pl.pet.typePet);
        info.add(pl.pet.gender);
        info.add(pl.pet.name);
        info.add(pl.fusion != null ? pl.fusion.typeFusion : 0);
        int timeLeftFusion = (pl.fusion != null) ? (int) (Fusion.TIME_FUSION - (System.currentTimeMillis() - pl.fusion.lastTimeFusion)) : 0;
        info.add(timeLeftFusion < 0 ? 0 : timeLeftFusion);
        info.add(pl.pet.status);
        String petInfo = info.toJSONString();

        // 2. petPoint: [limitPower, power, tiemNang, stamina, maxStamina, hpg, mpg, dameg, defg, critg, hp, mp]
        JSONArray point = new JSONArray();
        point.add(pl.pet.nPoint.limitPower);
        point.add(pl.pet.nPoint.power);
        point.add(pl.pet.nPoint.tiemNang);
        point.add(pl.pet.nPoint.stamina);
        point.add(pl.pet.nPoint.maxStamina);
        point.add(pl.pet.nPoint.hpg);
        point.add(pl.pet.nPoint.mpg);
        point.add(pl.pet.nPoint.dameg);
        point.add(pl.pet.nPoint.defg);
        point.add(pl.pet.nPoint.critg);
        point.add(pl.pet.nPoint.hp);
        point.add(pl.pet.nPoint.mp);
        String petPoint = point.toJSONString();

        // 3. petBody
        String petBody = PlayerInventoryDAO.serializeItems(pl.pet.inventory.itemsBody);

        // 4. petSkill
        JSONArray petSkills = new JSONArray();
        if (pl.pet.playerSkill != null && pl.pet.playerSkill.skills != null) {
            for (Skill s : pl.pet.playerSkill.skills) {
                JSONArray pskill = new JSONArray();
                if (s.skillId != -1) {
                    pskill.add(s.template.id);
                    pskill.add(s.point);
                    pskill.add(s.lastTimeUseThisSkill);
                    pskill.add(s.currLevel);
                } else {
                    pskill.add(-1);
                    pskill.add(0);
                    pskill.add(0);
                    pskill.add(0);
                }
                petSkills.add(pskill.toJSONString());
            }
        }
        String petSkill = petSkills.toJSONString();

        arr.add(petInfo);
        arr.add(petPoint);
        arr.add(petBody);
        arr.add(petSkill);
        return arr.toJSONString();
    }

    public static void loadMabuEgg(Player player, String jsonMabuEgg) {
        if (player == null || jsonMabuEgg == null || jsonMabuEgg.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonMabuEgg);
            if (dataArray != null && !dataArray.isEmpty()) {
                player.mabuEgg = new MabuEgg(player,
                        Long.parseLong(String.valueOf(dataArray.get(0))),
                        Long.parseLong(String.valueOf(dataArray.get(1))));
            }
        } catch (Exception e) {
            Logger.logException(PlayerPetDAO.class, e, "Lỗi load data_mabu_egg player=" + player.name);
        }
    }

    public static void loadDuaHauEgg(Player player, String jsonDuaHauEgg) {
        if (player == null || jsonDuaHauEgg == null || jsonDuaHauEgg.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonDuaHauEgg);
            if (dataArray != null && !dataArray.isEmpty()) {
                player.DuaHauEgg = new DuaHauEgg(player,
                        Long.parseLong(String.valueOf(dataArray.get(0))),
                        Long.parseLong(String.valueOf(dataArray.get(1))));
            }
        } catch (Exception e) {
            Logger.logException(PlayerPetDAO.class, e, "Lỗi load data_duahau_egg player=" + player.name);
        }
    }

    public static void loadPet(Player player, String jsonPet) {
        if (player == null || jsonPet == null || jsonPet.isEmpty()) {
            return;
        }
        try {
            JSONArray petData = (JSONArray) JSONValue.parse(jsonPet);
            if (petData == null || petData.isEmpty()) {
                return;
            }

            // 1. Pet Info: [0]
            JSONArray infoArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(0)));
            Pet pet = new Pet(player);
            pet.id = -player.id;
            pet.typePet = Byte.parseByte(String.valueOf(infoArray.get(0)));
            pet.type = (byte) Integer.parseInt(String.valueOf(infoArray.get(0)));
            pet.gender = Byte.parseByte(String.valueOf(infoArray.get(1)));
            pet.name = String.valueOf(infoArray.get(2));
            player.fusion.typeFusion = Byte.parseByte(String.valueOf(infoArray.get(3)));
            player.fusion.lastTimeFusion = System.currentTimeMillis()
                    - (Fusion.TIME_FUSION - Integer.parseInt(String.valueOf(infoArray.get(4))));
            pet.status = Byte.parseByte(String.valueOf(infoArray.get(5)));

            // 2. Pet Points: [1]
            JSONArray pointArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(1)));
            pet.nPoint.limitPower = Byte.parseByte(String.valueOf(pointArray.get(0)));
            pet.nPoint.power = Long.parseLong(String.valueOf(pointArray.get(1)));
            pet.nPoint.tiemNang = Long.parseLong(String.valueOf(pointArray.get(2)));
            pet.nPoint.stamina = Short.parseShort(String.valueOf(pointArray.get(3)));
            pet.nPoint.maxStamina = Short.parseShort(String.valueOf(pointArray.get(4)));
            pet.nPoint.hpg = Integer.parseInt(String.valueOf(pointArray.get(5)));
            pet.nPoint.mpg = Integer.parseInt(String.valueOf(pointArray.get(6)));
            pet.nPoint.dameg = Integer.parseInt(String.valueOf(pointArray.get(7)));
            pet.nPoint.defg = Integer.parseInt(String.valueOf(pointArray.get(8)));
            pet.nPoint.critg = Integer.parseInt(String.valueOf(pointArray.get(9)));
            int hp = Integer.parseInt(String.valueOf(pointArray.get(10)));
            int mp = Integer.parseInt(String.valueOf(pointArray.get(11)));

            // 3. Pet Items Body: [2]
            JSONArray bodyArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(2)));
            for (int i = 0; i < bodyArray.size(); i++) {
                Item item;
                JSONArray dataItem = (JSONArray) JSONValue.parse(String.valueOf(bodyArray.get(i)));
                short tempId = Short.parseShort(String.valueOf(dataItem.get(0)));
                if (tempId != -1) {
                    item = ItemService.gI().createNewItem(tempId, Integer.parseInt(String.valueOf(dataItem.get(1))));
                    JSONArray options = (JSONArray) JSONValue.parse(String.valueOf(dataItem.get(2)).replaceAll("\"", ""));
                    for (int j = 0; j < options.size(); j++) {
                        JSONArray opt = (JSONArray) JSONValue.parse(String.valueOf(options.get(j)));
                        item.itemOptions.add(new Item.ItemOption(Integer.parseInt(String.valueOf(opt.get(0))),
                                Integer.parseInt(String.valueOf(opt.get(1)))));
                    }
                    item.createTime = Long.parseLong(String.valueOf(dataItem.get(3)));
                    if (item.template.id == 2132) {
                        SimpleDateFormat formatter = new SimpleDateFormat("dd/MM/yyyy");
                        try {
                            Date currentDate = new Date(item.createTime);
                            Date startDate = formatter.parse("15/03/2024");
                            Date endDate = formatter.parse("28/03/2024");
                            if (currentDate.compareTo(startDate) >= 0 && currentDate.compareTo(endDate) <= 0) {
                                Logger.warning("Thu hồi cải trang rồng lộn bug player=" + player.name);
                                item = ItemService.gI().createItemNull();
                            }
                        } catch (ParseException e) {
                            Logger.logException(PlayerPetDAO.class, e, "Lỗi parse HSD item pet player=" + player.name);
                        }
                    }
                    if (ItemService.gI().isOutOfDateTime(item)) {
                        item = ItemService.gI().createItemNull();
                    }
                } else {
                    item = ItemService.gI().createItemNull();
                }
                pet.inventory.itemsBody.add(item);
            }

            int requiredSize;
            switch (pet.typePet) {
                case 2: // Uub
                case 3: // kid beer
                case 4: // kid jiren
                    requiredSize = 9;
                    break;
                default:
                    requiredSize = 7;
                    break;
            }
            while (pet.inventory.itemsBody.size() < requiredSize) {
                pet.inventory.itemsBody.add(ItemService.gI().createItemNull());
            }

            // 4. Pet Skills: [3]
            JSONArray skillArray = (JSONArray) JSONValue.parse(String.valueOf(petData.get(3)));
            for (int i = 0; i < skillArray.size(); i++) {
                JSONArray skillTemp = (JSONArray) JSONValue.parse(String.valueOf(skillArray.get(i)));
                int tempId = Integer.parseInt(String.valueOf(skillTemp.get(0)));
                byte point = Byte.parseByte(String.valueOf(skillTemp.get(1)));
                Skill skill;
                if (point != 0) {
                    skill = SkillUtil.createSkill(tempId, point);
                } else {
                    skill = SkillUtil.createSkillLevel0(tempId);
                }
                if (skillTemp.size() > 3) {
                    skill.lastTimeUseThisSkill = Long.parseLong(String.valueOf(skillTemp.get(2)));
                    skill.currLevel = Short.parseShort(String.valueOf(skillTemp.get(3)));
                }
                switch (skill.template.id) {
                    case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC ->
                        skill.coolDown = 1000;
                }
                pet.playerSkill.skills.add(skill);
            }

            int maxSkillCount = 4;
            if (pet.typePet == 3 || pet.typePet == 4) {
                maxSkillCount = 5;
            }
            while (pet.playerSkill.skills.size() < maxSkillCount) {
                pet.playerSkill.skills.add(SkillUtil.createSkillLevel0(-1));
            }

            pet.nPoint.hp = hp;
            pet.nPoint.mp = mp;
            player.pet = pet;
        } catch (Exception e) {
            Logger.logException(PlayerPetDAO.class, e, "Lỗi load pet player=" + player.name);
        }
    }

    public static void loadAll(Player player, ResultSet rs) {
        try {
            loadMabuEgg(player, rs.getString("data_mabu_egg"));
            loadDuaHauEgg(player, rs.getString("data_duahau_egg"));
            loadPet(player, rs.getString("pet"));
        } catch (Exception e) {
            Logger.logException(PlayerPetDAO.class, e, "Lỗi loadAll Pet & Eggs player=" + (player != null ? player.name : "null"));
        }
    }

    public static void loadAll(Player player, LocalResultSet rs) {
        try {
            loadMabuEgg(player, rs.getString("data_mabu_egg"));
            loadDuaHauEgg(player, rs.getString("data_duahau_egg"));
            loadPet(player, rs.getString("pet"));
        } catch (Exception e) {
            Logger.logException(PlayerPetDAO.class, e, "Lỗi loadAll Pet & Eggs player=" + (player != null ? player.name : "null"));
        }
    }
}
