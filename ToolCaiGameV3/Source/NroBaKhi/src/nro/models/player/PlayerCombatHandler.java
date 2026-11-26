package nro.models.player;

import nro.models.skill.Skill;
import nro.services.EffectSkillService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.map.MapService;
import nro.systems.matches.dai_hoi_vo_thuat.The23rdMartialArtCongress;
import nro.systems.matches.giai_dau.The23rdMartialArtCongressManager;
import nro.utils.Util;

/**
 * Handler chuyên trách xử lý logic tiếp nhận sát thương và phòng thủ trong combat của Player
 * Bóc tách độc lập từ Player.java theo kiến trúc Clean Layered Architecture
 */
public class PlayerCombatHandler {

    public static int injured(Player victim, Player plAtt, long damage, boolean piercing, boolean isMobAttack) {
        if (victim == null || victim.isDie()) {
            return 0;
        }

        if (plAtt != null && !plAtt.equals(victim)) {
            victim.setTemporaryEnemies(plAtt);
        }

        if (plAtt != null && plAtt.playerSkill != null && plAtt.playerSkill.skillSelect != null && !plAtt.isBoss && victim.zone != null && MapService.gI().isMapMaBu(victim.zone.map.mapId)) {
            switch (plAtt.playerSkill.skillSelect.template.id) {
                case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC, Skill.DRAGON, Skill.DEMON, Skill.GALICK, Skill.LIEN_HOAN, Skill.KAIOKEN ->
                    damage = damage > victim.nPoint.hpMax / 20 ? victim.nPoint.hpMax / 20 : damage;
            }
        }
        if (plAtt != null && plAtt.isBoss && victim.effectSkin != null) {
            victim.effectSkin.isVoHinh = false;
            victim.effectSkin.lastTimeVoHinh = System.currentTimeMillis();
        }
        if (victim.isUntargetable) {
            return 0;
        }
        if (victim.isMabuHold && victim.zone != null && victim.zone.map.mapId != 128) {
            return 0;
        }
        if (plAtt != null && plAtt.effectSkill != null && plAtt.effectSkill.isBinh
                && !Util.canDoWithTime(plAtt.effectSkill.lastTimeUpBinh, 3000)) {
            return 0;
        }
        if (plAtt != null && plAtt.isPl() && victim.maBuHold != null && victim.zone != null && victim.zone.map.mapId == 128) {
            victim.precentMabuHold++;
            damage = 1;
        }
        if (plAtt != null && plAtt.idNRNM != -1 && (victim.isBoss || victim.isNewPet)) {
            return 1;
        }
        if (plAtt != null && (plAtt.idNRNM != -1 || victim.idNRNM != -1) && plAtt.clan != null && victim.clan != null && plAtt.clan == victim.clan) {
            Service.gI().chatJustForMe(plAtt, victim, "Ê cùng bang mà");
            return 0;
        }
        if (!Util.canDoWithTime(victim.lastTimeRevived, 1500)) {
            return 0;
        }

        if (plAtt != null && plAtt.playerSkill != null && plAtt.playerSkill.skillSelect != null) {
            switch (plAtt.playerSkill.skillSelect.template.id) {
                case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC -> {
                    if (victim.nPoint.voHieuChuong > 0) {
                        PlayerService.gI().hoiPhuc(victim, 0, (int) (damage * victim.nPoint.voHieuChuong / 100));
                        return 0;
                    }
                }
            }
        }

        int tlGiap = victim.nPoint.tlGiap;
        int tlNeDon = victim.nPoint.getRealTlNeDon();

        if (plAtt != null && !isMobAttack && plAtt.playerSkill != null && plAtt.playerSkill.skillSelect != null) {
            switch (plAtt.playerSkill.skillSelect.template.id) {
                case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC, Skill.DRAGON, Skill.DEMON, Skill.GALICK, Skill.LIEN_HOAN, Skill.KAIOKEN, Skill.QUA_CAU_KENH_KHI, Skill.MAKANKOSAPPO, Skill.DICH_CHUYEN_TUC_THOI ->
                    tlNeDon -= plAtt.nPoint.tlChinhXac;
                default ->
                    tlNeDon = 0;
            }

            if (plAtt.nPoint.tlXuyenGiap > 0) {
                tlGiap = Math.max(0, tlGiap - plAtt.nPoint.tlXuyenGiap);
            }
            if (plAtt.nPoint.tlSatThuongChuan > 0) {
                tlGiap = Math.max(0, tlGiap - plAtt.nPoint.tlSatThuongChuan);
            }
        }

        // Option 16: Né chí mạng +#%
        if (plAtt != null && plAtt.nPoint != null && plAtt.nPoint.isCrit && victim.nPoint != null && victim.nPoint.tlNeChiMang > 0) {
            if (Util.isTrue(victim.nPoint.tlNeChiMang, 100)) {
                damage = damage / 2;
            }
        }

        if (piercing) {
            tlGiap = 0;
        }

        if (tlNeDon > 90) {
            tlNeDon = 90;
        }
        if (tlGiap > 86) {
            tlGiap = 86;
        }

        if (Util.isTrue(tlNeDon, 100)) {
            return 0;
        }

        damage -= ((damage / 100) * tlGiap);

        if (!piercing) {
            damage = victim.nPoint.subDameInjureWithDeff(damage);
        }

        boolean isUseGX = false;
        if (!piercing && plAtt != null && plAtt.playerSkill != null && plAtt.playerSkill.skillSelect != null) {
            switch (plAtt.playerSkill.skillSelect.template.id) {
                case Skill.KAMEJOKO, Skill.MASENKO, Skill.ANTOMIC, Skill.DRAGON, Skill.DEMON, Skill.GALICK, Skill.LIEN_HOAN, Skill.KAIOKEN, Skill.QUA_CAU_KENH_KHI, Skill.MAKANKOSAPPO, Skill.DICH_CHUYEN_TUC_THOI ->
                    isUseGX = true;
            }
        }
        if ((isUseGX || isMobAttack) && victim.itemTime != null) {
            if (victim.itemTime.isUseGiapXen && !victim.itemTime.isUseGiapXen2) {
                damage /= 2;
            }
            if (victim.itemTime.isUseGiapXen2) {
                damage = damage / 100 * 40;
            }
        }

        if (!piercing && victim.effectSkill != null && victim.effectSkill.isShielding && !isMobAttack) {
            if (victim.idMark != null) {
                victim.idMark.setDamePST((int) Math.min(damage, 2_147_483_647L));
            }
            if (damage > victim.nPoint.hpMax) {
                EffectSkillService.gI().breakShield(victim);
            }
            damage = 1;
            if (victim.zone != null && MapService.gI().isMapPhoBan(victim.zone.map.mapId)) {
                damage = 10;
            }
        }
        damage = Math.min(damage, 2_147_483_647);
        if (isMobAttack && victim.charms != null && victim.charms.tdBatTu > System.currentTimeMillis() && damage >= victim.nPoint.hp) {
            damage = victim.nPoint.hp - 1;
        }

        if (victim.zone != null && victim.zone.map.mapId == 129) {
            if (damage >= victim.nPoint.hp) {
                victim.lostByDeath = true;
                The23rdMartialArtCongress mc = The23rdMartialArtCongressManager.gI().getMC(victim.zone);
                if (mc != null) {
                    mc.die();
                }
                return 0;
            }
        }
        if (victim.zone != null && victim.zone.map.mapId == 51) {
            victim.totalDamageTaken += damage;
        }
        victim.nPoint.subHP(damage);
        if ((plAtt != null || isMobAttack) && victim.isDie() && !victim.isBoss && !victim.isNewPet && !victim.isNewPet1) {
            if (Util.isTrue(victim.nPoint.tlBom, 100)) {
                victim.setBom(plAtt);
            } else {
                victim.setDie(plAtt);
            }
        }

        return (int) damage;
    }
}
