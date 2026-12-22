package nro.services.map;

import nro.consts.ConstNpc;
import nro.models.npc.Npc;
import nro.models.player.Player;
import nro.models.player.system.Template.NpcTemplate;
import nro.repositories.EventRepository;
import nro.server.Manager;
import java.util.ArrayList;
import java.util.List;
import nro.services.TaskGateService;

public class NpcManager {

    public static Npc getByIdAndMap(int id, int mapId) {
        for (Npc npc : Manager.NPCS) {
            if (npc.tempId == id && npc.mapId == mapId) {
                return npc;
            }
        }
        return null;
    }

    public static Npc getNpc(byte tempId) {
        for (Npc npc : Manager.NPCS) {
            if (npc.tempId == tempId) {
                return npc;
            }
        }
        return null;
    }

    private static String resolveEffectiveEventCode(Npc npc) {
        if (npc == null) {
            return null;
        }
        if (npc.eventCode != null && !npc.eventCode.isBlank()) {
            return npc.eventCode.trim();
        }
        for (NpcTemplate tpl : Manager.NPC_TEMPLATES) {
            if (tpl != null && tpl.id == npc.tempId) {
                return (tpl.eventCode != null && !tpl.eventCode.isBlank()) ? tpl.eventCode.trim() : null;
            }
        }
        return null;
    }

    public static List<Npc> getNpcsByMapPlayer(Player player) {
    List<Npc> list = new ArrayList<>();
    if (player.zone != null) {
        for (Npc npc : player.zone.map.npcs) {
            String effectiveEvent = resolveEffectiveEventCode(npc);
            if (effectiveEvent != null && !EventRepository.gI().isEventActive(effectiveEvent)) {
                continue;
            }
            // Điều kiện loại trừ NPC QUẢ TRỨNG
            if (npc.tempId == ConstNpc.QUA_TRUNG && player.mabuEgg == null && player.zone.map.mapId == (21 + player.gender)) {
                continue;
            } 
            // Điều kiện loại trừ NPC dưa hấu
            if (npc.tempId == ConstNpc.DUA_HAU && player.DuaHauEgg == null && player.zone.map.mapId == (21 + player.gender)) {
                continue;
            } 
            // Điều kiện loại trừ NPC CALICK dựa vào nhiệm vụ
            else if (!TaskGateService.canSeeNpc(player, npc.tempId)) {
                continue;
            } 
            // Điều kiện loại trừ NPC QUOC_VUONG nếu sức mạnh của người chơi nhỏ hơn 17 tỷ
            else if (npc.tempId == ConstNpc.QUOC_VUONG && player.nPoint.power < 17000000000L) {
                continue;
            }
            list.add(npc);
        }
    }
    return list;
}

}