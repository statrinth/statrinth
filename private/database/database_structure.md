## 4 tables (projects, versions, statistics, metadata). 

# Projects (projects) 

- Modrinth project ID -     project_id CHAR(8) PRIMARY KEY - project id always has 8 chars ex: P7dR8mSH, AANobbMI, io6m5BJZ
- Project name -            project_name VARCHAR(64) - max 64 chars ex: Fabric API
- Project slug -            project_slug VARCHAR(64) - for URL (*can be different from project name) slug ex: (fabric-api) - slug use: https://modrinth.com/mod/fabric-api Regex: ^[\\w!@$()`.+,"\\-']{3,64}$
- Description (short) -     summary VARCHAR(256) - max 256 chars
- *Project type -           DNE - max 12 chars [mod/modpack/resourcepack/shader] We ONLY care about mods, so filter out search results and only store mods. This data is irrelevant to store.
- Current total downloads - downloads UNSIGNED INT - self explanitory
- Last indexed timestamp -  last_indexed TIMESTAMP - ISO-8601 (YYYY-MM-DD Hr:Min:Sec:Ms 2022-09-27 18:00:00.000)

# Versions (versions) 

- version index -                   version_index UNSIGNED SMALLINT AUTO_INCREMENT PRIMARY KEY - when we add a new version, we automatically give it an index for indexing (indexing metadata status)
- project discontinued -            discontinued BOOL - If a project is removed from modrinth, set the project as discontinued so that it is ignored during next indexing.
- Modrinth version ID 🔑 -          version_id CHAR(8)
- Project ID 🔗 -                   project_id CHAR(8)
- Version name -                    version_name VARCHAR(64)
- *Minecraft version or versions -   game_version VARCHAR(32) - api lists it as game_versions in an array - use the last version listed in the array.
- *Loader information -              loader - I don't think this matters since there is no way to filter out the downloads per version. For instance, loader could be {"fabric", "forge", "neoforge"} but we have no idea the downloads for each indevidual loader.
- Version type -                    version_type VARCHAR(8) - [release/beta/alpha]

# Download statistics (statistics) 

- Minecraft version 🔗 - game_version VARCHAR(32) - aka (1.8, 1.21.11, 26.1, 26.2)
- Download count - downloads INT UNSIGNED - total number of downloads for this minecraft version across all versions
- Recorded date - recorded_date DATE - The date this of this download collection
- Timestamp of collection - same as last successful update in indexing metadate at the time of each added row

# Indexing metadata (metadata) 

- Indexing status -         indexing_status UNSIGNED SMALLINT - the version index (in versions table) that is currently being indexed during the daily update.
- Last successful update -  last_update TIMESTAMP
- Last failed update -      last_failed_update TIMESTAMP
- Error message -           error_msg VARCHAR(256)
- Retry information -       retry_info VARCHAR(256)