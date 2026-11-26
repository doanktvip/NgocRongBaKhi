package nro.models.skill;

import java.util.ArrayList;
import java.util.List;
import nro.models.player.Player;
import nro.services.Service;
import nro.network.Message;

/**
 *
 * @author By Mr Blue
 * 
 */

public class PlayerSkill {

    private Player player;
    public List<Skill> skills;
    public Skill skillSelect;

    public PlayerSkill(Player player) {
        this.player = player;
        skills = new ArrayList<>();
    }

    // =========================================================================
    // [REFACTOR OOP] KHỞI TẠO BỘ KỸ NĂNG BAN ĐẦU THEO HÀNH TINH (GENDER)
    // Chiêu 1 khởi tạo level 1, các chiêu còn lại level 0 và cấu hình phím tắt mặc định
    // =========================================================================
    public void initDefaultSkills(byte gender) {
        skills.clear();
        // Danh sách ID kỹ năng ban đầu theo hành tinh:
        // Trái Đất (0): 0:Dragon, 1:Kamejoko, 6:Thái Dương Hạ San, 9:QCKK, 10:Dịch chuyển, 20:Quả cầu Khỉ, 22:Khiên, 19:Tự sát/Skill 8
        // Namếc (1):    2:Demon, 3:Masenko, 7:Trị thương, 11:Laze, 12:Đẻ trứng, 17:Biến khổng lồ, 18:Liên hoàn, 19:Skill 8
        // Xayda (2):    4:Galick, 5:Antomic, 8:Biến Khỉ, 13:Tự sát, 14:Tái tạo, 21:Huyt sáo, 23:Trói, 19:Skill 8
        int[] skillsArr = gender == 0 ? new int[]{0, 1, 6, 9, 10, 20, 22, 19}
                : gender == 1 ? new int[]{2, 3, 7, 11, 12, 17, 18, 19}
                : new int[]{4, 5, 8, 13, 14, 21, 23, 19};
        for (int i = 0; i < skillsArr.length; i++) {
            Skill skill;
            if (i == 0) {
                skill = SkillUtil.createSkill(skillsArr[i], 1); // Chiêu đánh cơ bản khởi đầu ở Level 1
            } else {
                skill = SkillUtil.createSkillLevel0(skillsArr[i]); // Các chiêu thức còn lại ở Level 0 (chưa học)
            }
            skills.add(skill);
        }
        skillShortCut[0] = (byte) (gender == 0 ? 0 : gender == 1 ? 2 : 4); // Phím tắt ô số 1: gán chiêu đấm cơ bản
        for (int i = 1; i < 10; i++) {
            skillShortCut[i] = -1;                  // Các ô phím tắt từ 2-10 để trống (-1)
        }
        if (!skills.isEmpty()) {
            skillSelect = skills.get(0);            // Mặc định chọn chiêu đấm cơ bản khi vào game
        }
    }

    public Skill getSkillbyId(int id) {
        for (Skill skill : skills) {
            if (skill.template.id == id) {
                return skill;
            }
        }
        return null;
    }

    public byte[] skillShortCut = new byte[10];

    public void sendSkillShortCut() {
        Message msg;
        try {
            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("KSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
            msg.cleanup();
            msg = Service.gI().messageSubCommand((byte) 61);
            msg.writer().writeUTF("OSkill");
            msg.writer().writeInt(skillShortCut.length);
            msg.writer().write(skillShortCut);
            player.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    public boolean prepareQCKK;
    public boolean prepareTuSat;
    public boolean prepareLaze;

    public long lastTimePrepareQCKK;
    public long lastTimePrepareTuSat;
    public long lastTimePrepareLaze;

    public byte getIndexSkillSelect() {
        switch (skillSelect.template.id) {
            case Skill.DRAGON:
            case Skill.DEMON:
            case Skill.GALICK:
            case Skill.KAIOKEN:
            case Skill.LIEN_HOAN:
                return 1;
            case Skill.KAMEJOKO:
            case Skill.ANTOMIC:
            case Skill.MASENKO:
                return 2;
            case Skill.LIEN_HOAN_CHUONG:
            case Skill.SUPER_KAME:
            case Skill.MA_PHONG_BA:
                return 4;
            default:
                return 3;
        }
    }

    public byte getSizeSkill() {
        byte size = 0;
        for (Skill skill : skills) {
            if (skill.skillId != -1) {
                size++;
            }
        }
        return size;
    }

    public void dispose() {
        if (this.skillSelect != null) {
            this.skillSelect.dispose();
        }
        if (this.skills != null) {
            for (Skill skill : this.skills) {
                skill.dispose();
            }
            this.skills.clear();
        }
        this.player = null;
        this.skillSelect = null;
        this.skills = null;
    }
}
