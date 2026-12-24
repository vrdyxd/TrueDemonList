#include <Geode/Geode.hpp>
#include <Geode/ui/TextInput.hpp>
#include <Geode/modify/LevelInfoLayer.hpp>
#include <Geode/modify/LevelSearchLayer.hpp>
#include <Geode/modify/CreatorLayer.hpp>
#include <Geode/utils/web.hpp>
#include <Geode/utils/async.hpp>

#include <algorithm>
#include <cmath>
#include <fmt/format.h>
#include <optional>
#include <string>
#include <unordered_map>
#include <vector>

using namespace geode::prelude;

namespace {

struct ListLevelEntry {
    int rank = 0;
    int ingameId = 0;
    std::string name;
    std::string publisher;
    std::string verifier;
    std::string tier;
    int requirement = 100;
    double fullScore = 0.0;
    std::optional<double> listPercentScore;
    int victorCount = 0;
    std::vector<std::string> tags;
};

static std::unordered_map<int, std::optional<ListLevelEntry>> g_levelCache;

std::string normalizedBaseUrl() {
    auto url = Mod::get()->getSettingValue<std::string>("api-base-url");
    while (!url.empty() && (url.back() == '/' || url.back() == ' ')) {
        url.pop_back();
    }
    while (!url.empty() && url.front() == ' ') {
        url.erase(url.begin());
    }
    // Strip accidental /api/v1 or /api suffix if user pasted the API URL instead of site root
    auto stripSuffix = [&](std::string const& sfx) {
        if (url.size() >= sfx.size() && url.compare(url.size() - sfx.size(), sfx.size(), sfx) == 0) {
            url.erase(url.size() - sfx.size());
        }
    };
    stripSuffix("/api/v1");
    stripSuffix("/api");
    while (!url.empty() && url.back() == '/') {
        url.pop_back();
    }
    return url;
}

std::string percentEncode(std::string const& s) {
    static char const* hex = "0123456789ABCDEF";
    std::string out;
    out.reserve(s.size() * 2);
    for (unsigned char c : s) {
        if ((c >= 'A' && c <= 'Z') || (c >= 'a' && c <= 'z') || (c >= '0' && c <= '9')
            || c == '-' || c == '_' || c == '.' || c == '~') {
            out.push_back(static_cast<char>(c));
        } else {
            out.push_back('%');
            out.push_back(hex[(c >> 4) & 0xF]);
            out.push_back(hex[c & 0xF]);
        }
    }
    return out;
}

int readIntField(matjson::Value const& obj, std::initializer_list<char const*> keys, int fallback = 0) {
    for (auto const* k : keys) {
        if (!obj.contains(k) || obj[k].isNull()) continue;
        if (auto n = obj[k].asInt()) return static_cast<int>(*n);
        if (auto s = obj[k].asString()) {
            try { return std::stoi(*s); } catch (...) {}
        }
    }
    return fallback;
}

std::optional<double> readOptDoubleField(matjson::Value const& obj, std::initializer_list<char const*> keys) {
    for (auto const* k : keys) {
        if (!obj.contains(k) || obj[k].isNull()) continue;
        if (auto d = obj[k].asDouble()) return *d;
        if (auto n = obj[k].asInt()) return static_cast<double>(*n);
        if (auto s = obj[k].asString()) {
            try { return std::stod(*s); } catch (...) {}
        }
    }
    return std::nullopt;
}

std::optional<ListLevelEntry> parseLevelObject(matjson::Value const& lv) {
    if (!lv.isObject()) {
        return std::nullopt;
    }
    ListLevelEntry entry;
    entry.rank = readIntField(lv, {"placement", "position", "place"}, 0);
    if (entry.rank <= 0) {
        return std::nullopt;
    }
    entry.ingameId = readIntField(lv, {"ingame_id", "level_id"}, 0);
    entry.name = lv["name"].asString().unwrapOr("");
    entry.publisher = lv["publisher"].asString().unwrapOr("");
    entry.verifier = lv["verifier"].asString().unwrapOr("");
    entry.tier = lv["tier"].asString().unwrapOr(lv["division"].asString().unwrapOr(""));
    entry.requirement = readIntField(lv, {"min_progress", "requirement", "list_pct"}, 100);
    entry.fullScore = readOptDoubleField(lv, {"score_100", "points_100", "score_full", "full_score"}).value_or(0.0);
    entry.listPercentScore = readOptDoubleField(lv, {"score_list_pct", "points_list", "score_list_percent"});
    entry.victorCount = readIntField(lv, {"victors_count", "victor_count"}, 0);

    if (lv.contains("tags") && lv["tags"].isArray()) {
        if (auto arr = lv["tags"].asArray()) {
            for (auto const& t : *arr) {
                if (t.isObject()) {
                    if (auto tn = t["name"].asString()) entry.tags.push_back(*tn);
                } else if (auto ts = t.asString()) {
                    entry.tags.push_back(*ts);
                }
            }
        }
    }
    return entry;
}

std::optional<ListLevelEntry> parseLevelResponse(matjson::Value const& root) {
    if (root.contains("level") && root["level"].isObject()) {
        return parseLevelObject(root["level"]);
    }
    if (root.contains("data") && root["data"].isObject()) {
        return parseLevelObject(root["data"]);
    }
    return parseLevelObject(root);
}

/**
 * In-Game True DemonList Ranked Browser Popup (Top #1 -> #2 -> #3 ...)
 * Opens directly from Search (LevelSearchLayer) or CreatorLayer,
 * fetches live levels from /api/v1/levels (with full tier filtering & pagination),
 * and opens any level directly inside Geometry Dash.
 */
class TDLBrowserPopup : public geode::Popup<> {
protected:
    async::TaskHolder<web::WebResponse> m_listReq;
    ScrollLayer* m_scroll = nullptr;
    CCLabelBMFont* m_statusLabel = nullptr;
    CCLabelBMFont* m_pageLabel = nullptr;
    geode::TextInput* m_searchInput = nullptr;
    int m_page = 0;
    int m_totalPages = 1;
    static constexpr int PAGE_SIZE = 25;
    std::string m_tier = "all";
    std::string m_search;

    bool setup() override {
        auto listName = Mod::get()->getSettingValue<std::string>("list-label");
        this->setTitle(fmt::format("{} — Ranked List", listName));

        auto size = m_mainLayer->getContentSize();

        // Row 1: Tier filter bar (All | Main | Extended | Advanced | Unbounded)
        auto* tierMenu = CCMenu::create();
        tierMenu->setPosition({size.width / 2.f, size.height - 48.f});
        tierMenu->setLayout(RowLayout::create()->setGap(4.f));

        auto addTierBtn = [&](char const* label, std::string tierKey) {
            auto* spr = ButtonSprite::create(label, 0, false, "goldFont.fnt", "GJ_button_01.png", 22.f, 0.38f);
            auto* btn = CCMenuItemSpriteExtra::create(spr, this, menu_selector(TDLBrowserPopup::onTierClick));
            btn->setUserObject("tier", CCString::create(tierKey));
            tierMenu->addChild(btn);
        };
        addTierBtn("All", "all");
        addTierBtn("Main", "main");
        addTierBtn("Extended", "extended");
        addTierBtn("Advanced", "advanced");
        addTierBtn("Unbounded", "unbounded");
        tierMenu->updateLayout();
        m_mainLayer->addChild(tierMenu);

        // Row 2: Live level search bar (by name, creator, or GD ID)
        float searchY = size.height - 78.f;
        m_searchInput = geode::TextInput::create(255.f, "Search level name or ID...", "bigFont.fnt");
        m_searchInput->setPosition({size.width / 2.f - 54.f, searchY});
        m_searchInput->setScale(0.85f);
        m_searchInput->setMaxCharCount(64);
        m_mainLayer->addChild(m_searchInput);

        auto* searchMenu = CCMenu::create();
        searchMenu->setPosition({size.width / 2.f + 132.f, searchY});
        searchMenu->setLayout(RowLayout::create()->setGap(6.f));

        auto* goSpr = ButtonSprite::create("Search", 52, true, "goldFont.fnt", "GJ_button_01.png", 22.f, 0.42f);
        auto* goBtn = CCMenuItemSpriteExtra::create(goSpr, this, menu_selector(TDLBrowserPopup::onSearchClick));
        searchMenu->addChild(goBtn);

        auto* clrSpr = ButtonSprite::create("X", 22, true, "bigFont.fnt", "GJ_button_06.png", 22.f, 0.42f);
        auto* clrBtn = CCMenuItemSpriteExtra::create(clrSpr, this, menu_selector(TDLBrowserPopup::onClearSearch));
        searchMenu->addChild(clrBtn);

        searchMenu->updateLayout();
        m_mainLayer->addChild(searchMenu);

        // Scrollable level list panel
        CCSize listSize = {size.width - 36.f, size.height - 142.f};
        auto* bg = CCScale9Sprite::create("square02_001.png");
        bg->setOpacity(75);
        bg->setContentSize(listSize);
        bg->setPosition({size.width / 2.f, 42.f + listSize.height / 2.f});
        m_mainLayer->addChild(bg);

        m_scroll = ScrollLayer::create(listSize);
        m_scroll->setPosition({18.f, 42.f});
        m_mainLayer->addChild(m_scroll);

        m_statusLabel = CCLabelBMFont::create("Loading levels...", "bigFont.fnt");
        m_statusLabel->setScale(0.40f);
        m_statusLabel->setPosition({size.width / 2.f, 42.f + listSize.height / 2.f});
        m_mainLayer->addChild(m_statusLabel, 5);

        // Pagination & refresh footer
        auto* navMenu = CCMenu::create();
        navMenu->setPosition({size.width / 2.f, 22.f});
        navMenu->setLayout(RowLayout::create()->setGap(14.f));

        auto* prevSpr = CCSprite::createWithSpriteFrameName("GJ_arrow_01_001.png");
        prevSpr->setScale(0.62f);
        auto* prevBtn = CCMenuItemSpriteExtra::create(prevSpr, this, menu_selector(TDLBrowserPopup::onPrevPage));
        navMenu->addChild(prevBtn);

        m_pageLabel = CCLabelBMFont::create("Page 1", "goldFont.fnt");
        m_pageLabel->setScale(0.46f);
        navMenu->addChild(m_pageLabel);

        auto* nextSpr = CCSprite::createWithSpriteFrameName("GJ_arrow_01_001.png");
        nextSpr->setFlipX(true);
        nextSpr->setScale(0.62f);
        auto* nextBtn = CCMenuItemSpriteExtra::create(nextSpr, this, menu_selector(TDLBrowserPopup::onNextPage));
        navMenu->addChild(nextBtn);

        auto* refSpr = CCSprite::createWithSpriteFrameName("GJ_updateBtn_001.png");
        refSpr->setScale(0.55f);
        auto* refBtn = CCMenuItemSpriteExtra::create(refSpr, this, menu_selector(TDLBrowserPopup::onRefresh));
        navMenu->addChild(refBtn);

        navMenu->updateLayout();
        m_mainLayer->addChild(navMenu);

        this->fetchPage();
        return true;
    }

    void onTierClick(CCObject* sender) {
        if (auto* btn = static_cast<CCMenuItemSpriteExtra*>(sender)) {
            if (auto* str = static_cast<CCString*>(btn->getUserObject("tier"))) {
                m_tier = str->getCString();
                m_page = 0;
                m_totalPages = 1;
                this->fetchPage();
            }
        }
    }

    void onPrevPage(CCObject*) {
        if (m_page > 0) {
            m_page--;
            this->fetchPage();
        }
    }

    void onNextPage(CCObject*) {
        if (m_page + 1 < m_totalPages) {
            m_page++;
            this->fetchPage();
        }
    }

    void onRefresh(CCObject*) {
        g_levelCache.clear();
        this->fetchPage();
    }

    void onSearchClick(CCObject*) {
        m_search = m_searchInput ? m_searchInput->getString() : "";
        m_page = 0;
        m_totalPages = 1;
        this->fetchPage();
    }

    void onClearSearch(CCObject*) {
        m_search.clear();
        if (m_searchInput) {
            m_searchInput->setString("");
        }
        m_page = 0;
        m_totalPages = 1;
        this->fetchPage();
    }

    void fetchPage() {
        auto baseUrl = normalizedBaseUrl();
        if (baseUrl.empty() || baseUrl == "https://your-list.example") {
            m_statusLabel->setString("Set Website URL in Geode Mod Settings");
            m_statusLabel->setVisible(true);
            return;
        }

        m_statusLabel->setString("Loading levels...");
        m_statusLabel->setVisible(true);
        m_pageLabel->setString(fmt::format("Page {}", m_page + 1).c_str());

        auto reqUrl = fmt::format(
            "{}/api/v1/levels?tier={}&page={}&limit={}",
            baseUrl, m_tier, m_page + 1, PAGE_SIZE
        );
        if (!m_search.empty()) {
            reqUrl += "&q=" + percentEncode(m_search);
        }
        auto req = web::WebRequest();
        req.userAgent("TrueDemonList-Geode/2.1");
        req.timeout(std::chrono::seconds(8));

        m_listReq.spawn(
            req.get(reqUrl),
            [this](web::WebResponse resp) {
                if (!resp.ok()) {
                    m_statusLabel->setString(fmt::format("HTTP {} — Check Website URL", resp.code()).c_str());
                    m_statusLabel->setVisible(true);
                    return;
                }
                auto jsonRes = resp.json();
                if (!jsonRes) {
                    m_statusLabel->setString("Invalid JSON (host blocked API?)");
                    m_statusLabel->setVisible(true);
                    return;
                }
                auto const& root = *jsonRes;
                matjson::Value const* arrVal = nullptr;
                int total = 0;
                int pages = 0;

                if (root.contains("data") && root["data"].isObject()) {
                    auto const& d = root["data"];
                    total = readIntField(d, {"total"}, 0);
                    pages = readIntField(d, {"pages", "total_pages"}, 0);
                    if (d.contains("items") && d["items"].isArray()) arrVal = &d["items"];
                    else if (d.contains("list") && d["list"].isArray()) arrVal = &d["list"];
                    else if (d.contains("levels") && d["levels"].isArray()) arrVal = &d["levels"];
                } else if (root.contains("items") && root["items"].isArray()) {
                    arrVal = &root["items"];
                } else if (root.contains("list") && root["list"].isArray()) {
                    arrVal = &root["list"];
                }

                if (pages > 0) {
                    m_totalPages = pages;
                } else if (total > 0) {
                    m_totalPages = std::max(1, (total + PAGE_SIZE - 1) / PAGE_SIZE);
                } else {
                    m_totalPages = m_page + 1;
                }
                m_pageLabel->setString(fmt::format("{}/{}", m_page + 1, m_totalPages).c_str());

                std::vector<ListLevelEntry> levels;
                if (arrVal) {
                    if (auto arr = arrVal->asArray()) {
                        for (auto const& item : *arr) {
                            if (auto parsed = parseLevelObject(item)) {
                                levels.push_back(*parsed);
                            }
                        }
                    }
                }
                this->populateRows(levels);
            }
        );
    }

    void populateRows(std::vector<ListLevelEntry> const& levels) {
        auto* content = m_scroll->m_contentLayer;
        content->removeAllChildren();

        if (levels.empty()) {
            m_statusLabel->setString("No levels on this page");
            m_statusLabel->setVisible(true);
            return;
        }
        m_statusLabel->setVisible(false);

        float const rowH = 42.f;
        float const width = m_scroll->getContentSize().width;
        float const totalH = std::max(m_scroll->getContentSize().height, static_cast<float>(levels.size()) * rowH + 8.f);
        content->setContentSize({width, totalH});

        for (size_t i = 0; i < levels.size(); ++i) {
            auto const& lv = levels[i];
            float y = totalH - (static_cast<float>(i) + 0.5f) * rowH - 4.f;

            auto* rowBg = CCScale9Sprite::create("square02_001.png");
            rowBg->setOpacity(i % 2 == 0 ? 55 : 32);
            rowBg->setContentSize({width - 8.f, rowH - 4.f});
            rowBg->setPosition({width / 2.f, y});
            content->addChild(rowBg);

            // Rank (#1, #2, ...)
            auto* rankLbl = CCLabelBMFont::create(fmt::format("#{}", lv.rank).c_str(), "goldFont.fnt");
            rankLbl->setAnchorPoint({0.f, 0.5f});
            rankLbl->setScale(0.52f);
            rankLbl->setPosition({12.f, y + 6.f});
            content->addChild(rankLbl);

            // Level Name
            auto* nameLbl = CCLabelBMFont::create(lv.name.c_str(), "bigFont.fnt");
            nameLbl->setAnchorPoint({0.f, 0.5f});
            nameLbl->limitLabelWidth(width - 170.f, 0.46f, 0.22f);
            nameLbl->setPosition({64.f, y + 7.f});
            content->addChild(nameLbl);

            // Subtext: publisher + points (+ List % for Top-300)
            auto subText = (lv.rank <= 300 && lv.requirement < 100)
                ? fmt::format("by {}  |  {:.1f} pts ({}%)", lv.publisher.empty() ? "Unknown" : lv.publisher, lv.fullScore, lv.requirement)
                : fmt::format("by {}  |  {:.1f} pts", lv.publisher.empty() ? "Unknown" : lv.publisher, lv.fullScore);
            auto* subLbl = CCLabelBMFont::create(subText.c_str(), "chatFont.fnt");
            subLbl->setAnchorPoint({0.f, 0.5f});
            subLbl->setScale(0.56f);
            subLbl->setColor({190, 205, 230});
            subLbl->setPosition({64.f, y - 9.f});
            content->addChild(subLbl);

            // Open directly in Geometry Dash (or website fallback)
            auto* rowMenu = CCMenu::create();
            rowMenu->setPosition({width - 42.f, y});
            auto* viewSpr = ButtonSprite::create("View", 48, true, "bigFont.fnt", "GJ_button_01.png", 26.f, 0.45f);
            auto* viewBtn = CCMenuItemSpriteExtra::create(viewSpr, this, menu_selector(TDLBrowserPopup::onOpenLevel));
            viewBtn->setTag(lv.ingameId > 0 ? lv.ingameId : -lv.rank);
            rowMenu->addChild(viewBtn);
            content->addChild(rowMenu);
        }

        m_scroll->moveToTop();
    }

    void onOpenLevel(CCObject* sender) {
        int tag = sender->getTag();
        if (tag > 0) {
            auto* searchObj = GJSearchObject::create(SearchType::Search, std::to_string(tag));
            auto* scene = LevelBrowserLayer::scene(searchObj);
            CCDirector::sharedDirector()->pushScene(CCTransitionFade::create(0.3f, scene));
        } else {
            auto baseUrl = normalizedBaseUrl();
            if (!baseUrl.empty()) {
                web::openLinkInBrowser(fmt::format("{}/demons/{}", baseUrl, -tag));
            }
        }
    }

public:
    static TDLBrowserPopup* create() {
        auto* ret = new TDLBrowserPopup();
        if (ret && ret->initAnchored(440.f, 295.f)) {
            ret->autorelease();
            return ret;
        }
        delete ret;
        return nullptr;
    }
};

} // namespace

// ── 1. In-Game Rank Badge directly underneath Mana Orbs on LevelInfoLayer ──
class $modify(TDLLevelInfoLayer, LevelInfoLayer) {
    struct Fields {
        async::TaskHolder<web::WebResponse> m_request;
        std::optional<ListLevelEntry> m_entry;
        CCLabelBMFont* m_rankLabel = nullptr;
    };

    bool init(GJGameLevel* level, bool challenge) {
        if (!LevelInfoLayer::init(level, challenge)) {
            return false;
        }

        if (!level || level->m_levelID.value() <= 0) {
            return true;
        }

        int const levelId = level->m_levelID.value();
        bool const useCache = Mod::get()->getSettingValue<bool>("enable-cache");

        if (useCache) {
            auto it = g_levelCache.find(levelId);
            if (it != g_levelCache.end()) {
                if (it->second.has_value()) {
                    this->applyListBadge(*it->second);
                }
                return true;
            }
        }

        auto baseUrl = normalizedBaseUrl();
        if (baseUrl.empty() || baseUrl == "https://your-list.example") {
            return true;
        }

        // Strict lookup by GD in-game ID so low IDs never collide with rank numbers
        auto reqUrl = fmt::format("{}/api/v1/level/classic/get?ingame_id={}", baseUrl, levelId);
        auto req = web::WebRequest();
        req.userAgent("TrueDemonList-Geode/2.1");
        req.timeout(std::chrono::seconds(6));

        m_fields->m_request.spawn(
            req.get(reqUrl),
            [this, levelId, useCache](web::WebResponse resp) {
                if (!resp.ok()) {
                    if (useCache && resp.code() == 404) {
                        g_levelCache[levelId] = std::nullopt;
                    }
                    return;
                }
                auto jsonRes = resp.json();
                if (!jsonRes) return;

                auto parsed = parseLevelResponse(*jsonRes);
                if (useCache) g_levelCache[levelId] = parsed;
                if (parsed.has_value()) {
                    this->applyListBadge(*parsed);
                }
            }
        );

        return true;
    }

    void applyListBadge(ListLevelEntry const& entry) {
        m_fields->m_entry = entry;

        auto const listName = Mod::get()->getSettingValue<std::string>("list-label");
        auto const showPoints = Mod::get()->getSettingValue<bool>("show-points");
        auto const showListPct = Mod::get()->getSettingValue<bool>("show-list-percent");

        std::string badgeText = fmt::format("#{} {}", entry.rank, listName);
        if (showPoints && showListPct && entry.rank <= 300 && entry.requirement < 100) {
            badgeText += fmt::format(" ({:.0f} pts | {}%)", entry.fullScore, entry.requirement);
        } else if (showPoints) {
            badgeText += fmt::format(" ({:.0f} pts)", entry.fullScore);
        } else if (showListPct && entry.rank <= 300 && entry.requirement < 100) {
            badgeText += fmt::format(" ({}%)", entry.requirement);
        }

        // Position directly underneath the Mana Orbs counter on LevelInfoLayer
        CCPoint targetPos = {CCDirector::sharedDirector()->getWinSize().width / 2.f - 100.f, 162.f};
        if (auto* orbsLabel = this->getChildByID("orbs-label")) {
            targetPos = {orbsLabel->getPositionX(), orbsLabel->getPositionY() - 16.f};
        } else if (auto* orbsIcon = this->getChildByID("orbs-icon")) {
            targetPos = {orbsIcon->getPositionX() + 10.f, orbsIcon->getPositionY() - 18.f};
        } else if (auto* starsLabel = this->getChildByID("stars-label")) {
            targetPos = {starsLabel->getPositionX(), starsLabel->getPositionY() - 34.f};
        }

        if (!m_fields->m_rankLabel) {
            auto* label = CCLabelBMFont::create(badgeText.c_str(), "goldFont.fnt");
            label->setID("tdl-rank-under-orbs"_spr);
            label->setScale(0.36f);
            label->setPosition(targetPos);
            this->addChild(label, 20);
            m_fields->m_rankLabel = label;
        } else {
            m_fields->m_rankLabel->setString(badgeText.c_str());
            m_fields->m_rankLabel->setPosition(targetPos);
        }

        if (auto* leftMenu = this->getChildByID("left-side-menu")) {
            if (!leftMenu->getChildByID("tdl-info-btn"_spr)) {
                auto* spr = CircleButtonSprite::createWithSpriteFrameName(
                    "GJ_infoIcon_001.png",
                    1.0f,
                    CircleBaseColor::Blue,
                    CircleBaseSize::MediumAlt
                );
                auto* btn = CCMenuItemSpriteExtra::create(spr, this, menu_selector(TDLLevelInfoLayer::onTDLInfo));
                btn->setID("tdl-info-btn"_spr);
                leftMenu->addChild(btn);
                leftMenu->updateLayout();
            }
        }
    }

    void onTDLInfo(CCObject*) {
        if (!m_fields->m_entry.has_value()) return;
        auto const& e = *m_fields->m_entry;
        auto const listName = Mod::get()->getSettingValue<std::string>("list-label");
        auto const showListPct = Mod::get()->getSettingValue<bool>("show-list-percent");

        std::string tagsStr = "None";
        if (!e.tags.empty()) {
            tagsStr.clear();
            for (size_t i = 0; i < e.tags.size(); ++i) {
                if (i > 0) tagsStr += ", ";
                tagsStr += e.tags[i];
            }
        }

        std::string pctLine;
        if (showListPct) {
            pctLine = (e.rank <= 300 && e.listPercentScore.has_value() && e.requirement < 100)
                ? fmt::format("<cy>List % ({}%):</c> {:.2f} pts\n", e.requirement, *e.listPercentScore)
                : "<cj>List %:</c> 100% only\n";
        }

        auto body = fmt::format(
            "<cg>Rank:</c> #{}\n"
            "<cg>100% Score:</c> {:.2f} pts\n"
            "{}"
            "<cl>Verifier:</c> {}\n"
            "<cl>Victors:</c> {}\n"
            "<cp>Tags:</c> {}",
            e.rank,
            e.fullScore,
            pctLine,
            e.verifier.empty() ? "Unknown" : e.verifier,
            e.victorCount,
            tagsStr
        );

        auto rank = e.rank;
        geode::createQuickPopup(
            fmt::format("{} — {}", listName, e.name).c_str(),
            body,
            "Close",
            "Open Website",
            [rank](auto*, bool openWeb) {
                if (openWeb) {
                    auto baseUrl = normalizedBaseUrl();
                    if (!baseUrl.empty()) {
                        web::openLinkInBrowser(fmt::format("{}/demons/{}", baseUrl, rank));
                    }
                }
            }
        );
    }
};

// ── 2. In-Game Search Tab Button on LevelSearchLayer (opens #1..#N list!) ──
class $modify(TDLLevelSearchLayer, LevelSearchLayer) {
    bool init(int type) {
        if (!LevelSearchLayer::init(type)) {
            return false;
        }

        auto* spr = CircleButtonSprite::createWithSpriteFrameName(
            "GJ_starsIcon_001.png",
            1.0f,
            CircleBaseColor::DarkPurple,
            CircleBaseSize::Medium
        );
        auto* btn = CCMenuItemSpriteExtra::create(
            spr,
            this,
            menu_selector(TDLLevelSearchLayer::onOpenTDLBrowser)
        );
        btn->setID("tdl-search-tab-btn"_spr);

        if (auto* menu = this->getChildByID("other-filter-menu")) {
            menu->addChild(btn);
            menu->updateLayout();
        } else {
            auto win = CCDirector::sharedDirector()->getWinSize();
            auto* fallback = CCMenu::create();
            fallback->setPosition({win.width - 34.f, win.height - 96.f});
            fallback->addChild(btn);
            this->addChild(fallback, 20);
        }

        return true;
    }

    void onOpenTDLBrowser(CCObject*) {
        if (auto* popup = TDLBrowserPopup::create()) {
            popup->show();
        }
    }
};

// ── 3. Quick Access Button on CreatorLayer too ─────────────────────────────
class $modify(TDLCreatorLayer, CreatorLayer) {
    bool init() {
        if (!CreatorLayer::init()) {
            return false;
        }
        if (auto* menu = this->getChildByID("bottom-left-menu")) {
            auto* spr = CircleButtonSprite::createWithSpriteFrameName(
                "GJ_starsIcon_001.png",
                1.0f,
                CircleBaseColor::DarkPurple,
                CircleBaseSize::Medium
            );
            auto* btn = CCMenuItemSpriteExtra::create(spr, this, menu_selector(TDLCreatorLayer::onOpenTDL));
            btn->setID("tdl-creator-tab-btn"_spr);
            menu->addChild(btn);
            menu->updateLayout();
        }
        return true;
    }

    void onOpenTDL(CCObject*) {
        if (auto* popup = TDLBrowserPopup::create()) {
            popup->show();
        }
    }
};
