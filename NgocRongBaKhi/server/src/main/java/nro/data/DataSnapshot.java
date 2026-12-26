package nro.data;

import nro.data.model.BgItemTemplate;
import nro.data.model.Caption;
import nro.data.model.FlagBag;
import nro.data.model.GameSettings;
import nro.data.model.Head2Frames;
import nro.data.model.HeadAvatar;
import nro.data.model.ImgByName;
import nro.data.model.IntrinsicTemplate;
import nro.data.model.ItemOptionTemplate;
import nro.data.model.ItemTemplate;
import nro.data.model.ItemTemplateOption;
import nro.data.model.MapMobSpawn;
import nro.data.model.MapNpcSpawn;
import nro.data.model.MapTemplate;
import nro.data.model.MapWaypoint;
import nro.data.model.MobTemplate;
import nro.data.model.NClassTemplate;
import nro.data.model.NpcTemplate;
import nro.data.model.PartTemplate;
import nro.data.model.PowerLimit;
import nro.data.model.ServerInfo;
import nro.data.model.SkillTemplate;

import java.util.ArrayList;
import java.util.Collections;
import java.util.Comparator;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/**
 * Snapshot bất biến của toàn bộ bảng metadata & template cốt lõi, cho phép reload nguyên tử bằng swap reference.
 */
public record DataSnapshot(
        Map<Integer, ServerInfo> servers,
        List<GameSettings> settings,
        Map<Integer, PartTemplate> parts,
        Map<Integer, HeadAvatar> headAvatars,
        Map<Integer, Head2Frames> head2Frames,
        Map<String, ImgByName> imgByNames,
        Map<Integer, BgItemTemplate> bgItems,
        Map<Integer, FlagBag> flagBags,
        List<Caption> captions,
        Map<Integer, PowerLimit> powerLimits,
        Map<Integer, NClassTemplate> nClasses,
        Map<Integer, List<SkillTemplate>> skillsByClass,
        Map<Integer, IntrinsicTemplate> intrinsics,
        Map<Integer, ItemOptionTemplate> itemOptions,
        Map<Integer, ItemTemplate> items,
        Map<Integer, MapTemplate> maps,
        Map<Integer, MobTemplate> mobs,
        Map<Integer, NpcTemplate> npcs
) {

    public DataSnapshot {
        servers = unmodifiableCopy(servers);
        settings = settings != null ? List.copyOf(settings) : List.of();
        parts = unmodifiableCopy(parts);
        headAvatars = unmodifiableCopy(headAvatars);
        head2Frames = unmodifiableCopy(head2Frames);
        imgByNames = unmodifiableCopy(imgByNames);
        bgItems = unmodifiableCopy(bgItems);
        flagBags = unmodifiableCopy(flagBags);
        captions = captions != null ? List.copyOf(captions) : List.of();
        powerLimits = unmodifiableCopy(powerLimits);
        nClasses = unmodifiableCopy(nClasses);
        skillsByClass = unmodifiableListMap(skillsByClass);
        intrinsics = unmodifiableCopy(intrinsics);
        itemOptions = unmodifiableCopy(itemOptions);
        items = unmodifiableCopy(items);
        maps = unmodifiableCopy(maps);
        mobs = unmodifiableCopy(mobs);
        npcs = unmodifiableCopy(npcs);
    }

    public static DataSnapshot empty() {
        return new DataSnapshot(
                Map.of(), List.of(), Map.of(), Map.of(), Map.of(), Map.of(),
                Map.of(), Map.of(), List.of(), Map.of(), Map.of(), Map.of(),
                Map.of(), Map.of(), Map.of(), Map.of(), Map.of(), Map.of()
        );
    }

    /**
     * Hợp nhất các bảng con (`item_template_option`, `map_waypoints`, `map_mobs`, `map_npcs`)
     * vào `ItemTemplate` và `MapTemplate` rồi đóng băng thành snapshot bất biến.
     */
    public static DataSnapshot assemble(
            List<ServerInfo> serverList,
            List<GameSettings> settingsList,
            List<PartTemplate> partList,
            List<HeadAvatar> headAvatarList,
            List<Head2Frames> head2FramesList,
            List<ImgByName> imgByNameList,
            List<BgItemTemplate> bgItemList,
            List<FlagBag> flagBagList,
            List<Caption> captionList,
            List<PowerLimit> powerLimitList,
            List<NClassTemplate> nClassList,
            List<SkillTemplate> skillList,
            List<IntrinsicTemplate> intrinsicList,
            List<ItemOptionTemplate> itemOptionList,
            List<ItemTemplate> rawItemList,
            List<ItemTemplateOption> itemTemplateOptions,
            List<MapTemplate> rawMapList,
            List<MapWaypoint> mapWaypoints,
            List<MapMobSpawn> mapMobs,
            List<MapNpcSpawn> mapNpcs,
            List<MobTemplate> mobList,
            List<NpcTemplate> npcList) {

        Map<Integer, List<ItemTemplateOption>> optsByItem = new LinkedHashMap<>();
        if (itemTemplateOptions != null) {
            for (ItemTemplateOption opt : itemTemplateOptions) {
                optsByItem.computeIfAbsent(opt.itemId(), k -> new ArrayList<>()).add(opt);
            }
        }

        Map<Integer, ItemTemplate> itemsById = new LinkedHashMap<>();
        if (rawItemList != null) {
            for (ItemTemplate raw : rawItemList) {
                List<ItemTemplateOption> attached = optsByItem.getOrDefault(raw.id(), List.of());
                ItemTemplate enriched = new ItemTemplate(
                        raw.id(), raw.type(), raw.gender(), raw.name(), raw.description(),
                        raw.level(), raw.iconId(), raw.part(), raw.upToUp(),
                        raw.head(), raw.body(), raw.leg(), attached
                );
                itemsById.put(enriched.id(), enriched);
            }
        }

        Map<Integer, List<MapWaypoint>> wpByMap = new LinkedHashMap<>();
        if (mapWaypoints != null) {
            List<MapWaypoint> sorted = new ArrayList<>(mapWaypoints);
            sorted.sort(Comparator.comparingInt(MapWaypoint::sortOrder).thenComparingInt(MapWaypoint::id));
            for (MapWaypoint wp : sorted) {
                wpByMap.computeIfAbsent(wp.mapId(), k -> new ArrayList<>()).add(wp);
            }
        }

        Map<Integer, List<MapMobSpawn>> mobsByMap = new LinkedHashMap<>();
        if (mapMobs != null) {
            List<MapMobSpawn> sorted = new ArrayList<>(mapMobs);
            sorted.sort(Comparator.comparingInt(MapMobSpawn::sortOrder).thenComparingInt(MapMobSpawn::id));
            for (MapMobSpawn mob : sorted) {
                mobsByMap.computeIfAbsent(mob.mapId(), k -> new ArrayList<>()).add(mob);
            }
        }

        Map<Integer, List<MapNpcSpawn>> npcsByMap = new LinkedHashMap<>();
        if (mapNpcs != null) {
            List<MapNpcSpawn> sorted = new ArrayList<>(mapNpcs);
            sorted.sort(Comparator.comparingInt(MapNpcSpawn::sortOrder).thenComparingInt(MapNpcSpawn::id));
            for (MapNpcSpawn npc : sorted) {
                npcsByMap.computeIfAbsent(npc.mapId(), k -> new ArrayList<>()).add(npc);
            }
        }

        Map<Integer, MapTemplate> mapsById = new LinkedHashMap<>();
        if (rawMapList != null) {
            for (MapTemplate raw : rawMapList) {
                MapTemplate enriched = new MapTemplate(
                        raw.id(), raw.name(), raw.zones(), raw.maxPlayer(), raw.type(),
                        raw.planetId(), raw.bgType(), raw.tileId(), raw.bgId(),
                        raw.genderType(), raw.active(), raw.eventCode(),
                        wpByMap.getOrDefault(raw.id(), List.of()),
                        mobsByMap.getOrDefault(raw.id(), List.of()),
                        npcsByMap.getOrDefault(raw.id(), List.of())
                );
                mapsById.put(enriched.id(), enriched);
            }
        }

        Map<Integer, List<SkillTemplate>> skillsMap = new LinkedHashMap<>();
        if (skillList != null) {
            for (SkillTemplate sk : skillList) {
                skillsMap.computeIfAbsent(sk.nclassId(), k -> new ArrayList<>()).add(sk);
            }
        }

        Map<Integer, ServerInfo> serversMap = new LinkedHashMap<>();
        if (serverList != null) {
            for (ServerInfo s : serverList) {
                serversMap.put(s.id(), s);
            }
        }

        Map<Integer, PartTemplate> partsMap = new LinkedHashMap<>();
        if (partList != null) {
            for (PartTemplate p : partList) {
                partsMap.put(p.id(), p);
            }
        }

        Map<Integer, HeadAvatar> headAvatarsMap = new LinkedHashMap<>();
        if (headAvatarList != null) {
            for (HeadAvatar ha : headAvatarList) {
                headAvatarsMap.put(ha.headId(), ha);
            }
        }

        Map<Integer, Head2Frames> head2Map = new LinkedHashMap<>();
        if (head2FramesList != null) {
            for (Head2Frames h : head2FramesList) {
                head2Map.put(h.id(), h);
            }
        }

        Map<String, ImgByName> imgMap = new LinkedHashMap<>();
        if (imgByNameList != null) {
            for (ImgByName img : imgByNameList) {
                imgMap.put(img.name(), img);
            }
        }

        Map<Integer, BgItemTemplate> bgMap = new LinkedHashMap<>();
        if (bgItemList != null) {
            for (BgItemTemplate bg : bgItemList) {
                bgMap.put(bg.id(), bg);
            }
        }

        Map<Integer, FlagBag> flagMap = new LinkedHashMap<>();
        if (flagBagList != null) {
            for (FlagBag fb : flagBagList) {
                flagMap.put(fb.id(), fb);
            }
        }

        Map<Integer, PowerLimit> powerMap = new LinkedHashMap<>();
        if (powerLimitList != null) {
            for (PowerLimit pl : powerLimitList) {
                powerMap.put(pl.id(), pl);
            }
        }

        Map<Integer, NClassTemplate> nClassMap = new LinkedHashMap<>();
        if (nClassList != null) {
            for (NClassTemplate nc : nClassList) {
                nClassMap.put(nc.id(), nc);
            }
        }

        Map<Integer, IntrinsicTemplate> intrinsicMap = new LinkedHashMap<>();
        if (intrinsicList != null) {
            for (IntrinsicTemplate in : intrinsicList) {
                intrinsicMap.put(in.id(), in);
            }
        }

        Map<Integer, ItemOptionTemplate> itemOptMap = new LinkedHashMap<>();
        if (itemOptionList != null) {
            for (ItemOptionTemplate opt : itemOptionList) {
                itemOptMap.put(opt.id(), opt);
            }
        }

        Map<Integer, MobTemplate> mobMap = new LinkedHashMap<>();
        if (mobList != null) {
            for (MobTemplate m : mobList) {
                mobMap.put(m.id(), m);
            }
        }

        Map<Integer, NpcTemplate> npcMap = new LinkedHashMap<>();
        if (npcList != null) {
            for (NpcTemplate n : npcList) {
                npcMap.put(n.id(), n);
            }
        }

        return new DataSnapshot(
                serversMap, settingsList, partsMap, headAvatarsMap, head2Map, imgMap,
                bgMap, flagMap, captionList, powerMap, nClassMap, skillsMap,
                intrinsicMap, itemOptMap, itemsById, mapsById, mobMap, npcMap
        );
    }

    public String summary() {
        int totalSkills = skillsByClass.values().stream().mapToInt(List::size).sum();
        int totalItemOpts = items.values().stream().mapToInt(i -> i.defaultOptions().size()).sum();
        int totalWaypoints = maps.values().stream().mapToInt(m -> m.waypoints().size()).sum();
        int totalMapMobs = maps.values().stream().mapToInt(m -> m.mobs().size()).sum();
        int totalMapNpcs = maps.values().stream().mapToInt(m -> m.npcs().size()).sum();
        return String.format(
                "servers=%d, settings=%d, parts=%d, headAvatars=%d, head2Frames=%d, imgByName=%d, "
                        + "bgItems=%d, flagBags=%d, captions=%d, powerLimits=%d, nClasses=%d, skills=%d, "
                        + "intrinsics=%d, itemOptions=%d, items=%d (defaultOpts=%d), "
                        + "maps=%d (waypoints=%d, mobs=%d, npcs=%d), mobTemplates=%d, npcTemplates=%d",
                servers.size(), settings.size(), parts.size(), headAvatars.size(), head2Frames.size(),
                imgByNames.size(), bgItems.size(), flagBags.size(), captions.size(), powerLimits.size(),
                nClasses.size(), totalSkills, intrinsics.size(), itemOptions.size(),
                items.size(), totalItemOpts, maps.size(), totalWaypoints, totalMapMobs, totalMapNpcs,
                mobs.size(), npcs.size()
        );
    }

    private static <K, V> Map<K, V> unmodifiableCopy(Map<K, V> source) {
        if (source == null || source.isEmpty()) {
            return Map.of();
        }
        return Collections.unmodifiableMap(new LinkedHashMap<>(source));
    }

    private static <K, V> Map<K, List<V>> unmodifiableListMap(Map<K, List<V>> source) {
        if (source == null || source.isEmpty()) {
            return Map.of();
        }
        Map<K, List<V>> copy = new LinkedHashMap<>();
        for (Map.Entry<K, List<V>> entry : source.entrySet()) {
            copy.put(entry.getKey(), entry.getValue() != null ? List.copyOf(entry.getValue()) : List.of());
        }
        return Collections.unmodifiableMap(copy);
    }
}
